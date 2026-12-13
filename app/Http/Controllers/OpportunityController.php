<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Support\PublicFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public Opportunities: jobs, internships, scholarships and similar posts that an admin approved
 * and whose deadline has not passed.
 */
class OpportunityController extends Controller
{
    public function index(): Response
    {
        $opportunities = Opportunity::published()
            ->with('business:id,slug,company_name,logo_url')
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->latest('reviewed_at')
            ->get()
            ->map(fn (Opportunity $o) => $this->present($o, withDescription: false))
            ->values();

        return Inertia::render('Opportunities/Index', [
            'opportunities' => $opportunities,
            'types' => Opportunity::TYPES,
        ]);
    }

    public function show(Opportunity $opportunity): Response
    {
        abort_unless($opportunity->isPublished(), 404);

        $opportunity->load('business:id,slug,company_name,logo_url');

        return Inertia::render('Opportunities/Show', [
            'opportunity' => $this->present($opportunity, withDescription: true),
        ]);
    }

    /** Public fields only: no submitter, status or review details. */
    private function present(Opportunity $o, bool $withDescription): array
    {
        return [
            'slug' => $o->slug,
            'title' => $o->title,
            'type' => $o->type,
            'type_label' => $o->type_label,
            'organisation' => $o->organisation,
            'location' => $o->location,
            'deadline' => $o->deadline?->toDateString(),
            'deadline_label' => $o->deadline?->format('j F Y'),
            'closing_soon' => $o->is_closing_soon,
            'excerpt' => \Illuminate\Support\Str::limit(strip_tags($o->description), 160),
            'description' => $withDescription ? $o->description : null,
            'apply_href' => $o->apply_href,
            'apply_is_email' => blank($o->apply_url) && filled($o->apply_email),
            'image_url' => $o->image_path ? PublicFile::url($o->image_path) : null,
            'posted' => $o->reviewed_at?->format('j F Y'),
            'business' => $o->business ? [
                'slug' => $o->business->slug,
                'name' => $o->business->company_name,
                'logo_url' => $o->business->logo_url ? PublicFile::url($o->business->logo_url) : null,
            ] : null,
        ];
    }
}
