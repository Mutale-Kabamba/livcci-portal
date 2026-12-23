<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Support\PublicFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Thinker\JobModule\Actions\SubmitApplication;
use Thinker\JobModule\Data\DocumentRequest;
use Thinker\JobModule\Data\FormField;
use Thinker\JobModule\Enums\ApplicationMode;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;

/**
 * Public Opportunities, backed by thinker/laravel-job-module: approved listings, applying on the
 * site (or by email / external link, as the poster chose) and tracking an application.
 */
class OpportunityController extends Controller
{
    public function index(): Response
    {
        $opportunities = $this->published()
            ->where(fn (Builder $q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
            ->with('owner')
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->latest('approved_at')
            ->get()
            ->map(fn (JobListing $l) => $this->present($l, full: false))
            ->values();

        return Inertia::render('Opportunities/Index', [
            'opportunities' => $opportunities,
            'types' => (array) config('job-module.opportunity_types'),
        ]);
    }

    public function show(string $slug): Response
    {
        $listing = $this->published()->where('slug', $slug)->with('owner')->firstOrFail();

        return Inertia::render('Opportunities/Show', [
            'opportunity' => $this->present($listing, full: true),
            'seo' => \App\Support\Seo::opportunity($listing),
            'reference' => session('application_reference'),
        ]);
    }

    public function apply(Request $request, string $slug, SubmitApplication $submit): RedirectResponse
    {
        $listing = $this->published()->where('slug', $slug)->firstOrFail();

        $application = $submit->handle(
            $listing,
            $request->only(['name', 'email', 'phone', 'answers', (string) config('job-module.applications.honeypot_field', 'website')]),
            array_filter((array) $request->file('documents', [])),
            $request->user(),
            $request->ip(),
        );

        return redirect()->route('opportunities.show', $listing->slug)
            ->with('application_reference', $application?->reference_code ?? 'received');
    }

    public function track(Request $request): Response
    {
        $result = null;
        $searched = $request->filled('code') && $request->filled('email');

        if ($searched) {
            $data = $request->validate([
                'code' => ['required', 'string', 'max:32'],
                'email' => ['required', 'email', 'max:190'],
            ]);

            /** @var JobApplication|null $application */
            $application = JobApplication::query()
                ->whereReference($data['code'])
                ->whereRaw('LOWER(applicant_email) = ?', [Str::lower(trim($data['email']))])
                ->with(['listing', 'interviewRounds'])
                ->first();

            $result = $application ? [
                'reference_code' => $application->reference_code,
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'applied' => $application->created_at?->format('j F Y'),
                'updated' => $application->reviewed_at?->format('j F Y'),
                'listing' => $application->listing ? [
                    'title' => $application->listing->title,
                    'organisation' => $this->organisation($application->listing),
                    'slug' => $application->listing->isPubliclyVisible() ? $application->listing->slug : null,
                ] : null,
                'interviews' => $application->status === ApplicationStatus::Interview
                    ? $application->interviewRounds->map->toPublicArray()->values()->all()
                    : [],
            ] : null;
        }

        return Inertia::render('Opportunities/Track', [
            'code' => (string) $request->query('code', ''),
            'email' => $searched ? (string) $request->query('email') : '',
            'searched' => $searched,
            'result' => $result,
        ]);
    }

    private function published(): Builder
    {
        return JobListing::query()->published();
    }

    /** Public fields only: no owner account, notes or approval details. */
    private function present(JobListing $l, bool $full): array
    {
        $mode = $l->effectiveApplicationMode();
        $business = $this->business($l);
        $closingSoon = $l->deadline !== null && $l->deadline->isBetween(today(), today()->addDays(7));

        $data = [
            'slug' => $l->slug,
            'title' => $l->title,
            'type' => $l->opportunity_type,
            'type_label' => $l->opportunityTypeLabel(),
            'organisation' => $this->organisation($l),
            'location' => $l->location,
            'work_mode' => \Thinker\JobModule\Enums\WorkMode::tryFrom((string) $l->work_mode)?->label(),
            'compensation' => $l->compensation,
            'deadline' => $l->deadline?->toDateString(),
            'deadline_label' => $l->deadline?->format('j F Y'),
            'closing_soon' => $closingSoon && ! $l->isExpired(),
            'excerpt' => Str::limit($l->summary ?: trim(html_entity_decode(strip_tags((string) $l->description))), 160),
            'posted' => ($l->approved_at ?? $l->created_at)?->format('j F Y'),
            'image_url' => \App\Support\OpportunityImages::url($l),
            'business' => $business ? [
                'slug' => $business->slug,
                'name' => $business->company_name,
                'logo_url' => $business->logo_url ? PublicFile::url($business->logo_url) : null,
            ] : null,
        ];

        if (! $full) {
            return $data;
        }

        $schema = $l->formSchema();

        return $data + [
            'summary' => $l->summary,
            'description_html' => self::sanitizer()->sanitize((string) $l->description),
            'closed' => $l->isExpired(),
            'apply' => [
                'mode' => $mode->value,
                'accepting' => $l->isAcceptingApplications(),
                'email' => $mode === ApplicationMode::Email ? $l->application_email : null,
                'email_href' => $mode === ApplicationMode::Email
                    ? 'mailto:' . $l->application_email . '?subject=' . rawurlencode($l->emailSubject())
                    : null,
                'documents_checklist' => $mode === ApplicationMode::Email ? array_values((array) $l->required_documents_checklist) : [],
                'external_url' => $mode === ApplicationMode::ExternalLink ? $l->external_url : null,
                'instructions' => $mode !== ApplicationMode::PlatformForm ? $l->application_instructions : null,
                'fields' => array_map(fn (FormField $f) => $f->toArray(), $schema->fields),
                'documents' => array_map(fn (DocumentRequest $d) => [
                    'key' => $d->key,
                    'label' => $d->label,
                    'required' => $d->required,
                    'accept' => $d->accept(),
                    'types_label' => $d->typesLabel(),
                    'max_size_mb' => $d->maxSizeMb,
                ], $schema->documents),
                'honeypot' => (string) config('job-module.applications.honeypot_field', 'website'),
            ],
        ];
    }

    private function organisation(JobListing $l): string
    {
        return $l->organization ?: ($this->business($l)?->company_name ?? 'Livingstone Chamber of Commerce & Industry');
    }

    /** @var array<int, BusinessProfile|null> */
    private array $businesses = [];

    /** The poster's listed business: the one named on the listing, else their only one. */
    private function business(JobListing $l): ?BusinessProfile
    {
        if (array_key_exists($l->getKey(), $this->businesses)) {
            return $this->businesses[$l->getKey()];
        }

        $owner = $l->owner;
        $match = null;
        if ($owner instanceof \App\Models\User) {
            $listed = BusinessProfile::where('user_id', $owner->getKey())
                ->where('is_active', true)
                ->get(['id', 'slug', 'company_name', 'logo_url']);

            $match = filled($l->organization)
                ? $listed->first(fn (BusinessProfile $b) => strcasecmp(trim($b->company_name), trim($l->organization)) === 0)
                : ($owner->is_admin ? null : ($listed->count() === 1 ? $listed->first() : null));
        }

        return $this->businesses[$l->getKey()] = $match;
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
                ->forceAttribute('a', 'target', '_blank')
        );
    }
}
