<?php

namespace App\Services;

use App\Models\BoardMember;
use App\Models\Committee;
use App\Models\MembershipTier;
use App\Models\PortalDocument;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\StrategicPillar;
use App\Support\StrategicPlanDefaults;
use Illuminate\Support\Facades\Cache;

/**
 * Single source of chamber content (Strategic Plan 2027–2030 + Constitution) for the public
 * Inertia site and the Filament member portal. Cached; flushed by model observers.
 */
class ChamberContentService
{
    public const CACHE_TAG_KEYS = [
        'chamber.pages', 'chamber.pillars', 'chamber.board', 'chamber.committees', 'chamber.tiers', 'chamber.documents',
    ];

    public static function flush(): void
    {
        foreach (self::CACHE_TAG_KEYS as $key) {
            Cache::forget($key);
        }
    }

    /** All site_contents for a page, keyed by section. */
    public function page(string $page): array
    {
        $pages = Cache::rememberForever('chamber.pages', fn () => SiteContent::all()
            ->groupBy('page')
            ->map(fn ($items) => $items->mapWithKeys(fn (SiteContent $c) => [$c->section => $c->content])->all())
            ->all());

        return $pages[$page] ?? [];
    }

    public function section(string $page, string $section, array $default = []): array
    {
        $value = $this->page($page)[$section] ?? null;

        return is_array($value) ? $value : $default;
    }

    public function pillars(): array
    {
        return Cache::rememberForever('chamber.pillars', function () {
            // Until an admin has added any pillars (e.g. a fresh, unseeded database),
            // show the plan's own pillars so the Strategic Plan pages are never empty.
            $pillars = StrategicPillar::exists()
                ? StrategicPillar::active()->get()
                : collect(StrategicPlanDefaults::pillars())
                    ->map(fn (array $attributes) => new StrategicPillar($attributes))
                    ->sortBy([['is_cross_cutting', 'asc'], ['sort', 'asc'], ['number', 'asc']]);

            return $pillars->map(fn (StrategicPillar $p) => $this->presentPillar($p))->values()->all();
        });
    }

    public function pillar(string $slug): ?array
    {
        return collect($this->pillars())->firstWhere('slug', $slug);
    }

    public function board(): array
    {
        return Cache::rememberForever('chamber.board', fn () => BoardMember::active()->ordered()->get()
            ->map(fn (BoardMember $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'position_key' => $m->position,
                'position' => $m->position_label,
                'portfolio' => $m->portfolio,
                'bio' => $m->bio,
                'group' => $m->group,
                'gender' => $m->gender,
                // Normalised {platform: value}, e.g. a legacy "Facebook" key becomes "facebook".
                'contact' => (object) \App\Support\SocialPlatforms::fromRows(\App\Support\SocialPlatforms::toRows($m->contact)),
                'photo_url' => $m->photo_url ? $this->publicUrl($m->photo_url) : null,
                'term_start' => $m->term_start?->toDateString(),
                'term_end' => $m->term_end?->toDateString(),
            ])
            ->all());
    }

    /** Board grouped for display: Office Bearers, Members at Large, Trustees, Secretariat. */
    public function boardGroups(): array
    {
        $order = ['Office Bearers', 'Members at Large', 'Trustees', 'Secretariat'];
        $grouped = collect($this->board())->groupBy('group');

        if (! $grouped->has('Trustees')) {
            $grouped->put('Trustees', collect());
        }

        return $grouped
            ->sortBy(fn ($_, $group) => array_search($group, $order, true))
            ->map(fn ($members, $group) => [
                'title' => $group,
                'members' => $members->values()->all(),
                'empty_message' => $group === 'Trustees' ? 'Awaiting appointment' : null,
            ])
            ->values()
            ->all();
    }

    public function committees(): array
    {
        return Cache::rememberForever('chamber.committees', fn () => Committee::active()->get()
            ->map(fn (Committee $c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                'chairperson' => $c->chairperson,
                'terms_of_reference' => $c->terms_of_reference,
                'members' => $c->members ?? [],
            ])
            ->all());
    }

    public function tiers(): array
    {
        return Cache::rememberForever('chamber.tiers', fn () => MembershipTier::active()->get()
            ->map(fn (MembershipTier $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'class' => $t->class,
                'class_label' => $t->class_label,
                'name' => $t->name,
                'label' => $t->option_label,
                'description' => $t->description,
                'employee_band' => $t->employee_band,
                'min_employees' => $t->min_employees,
                'max_employees' => $t->max_employees,
                'annual_fee' => (float) $t->annual_fee,
                'benefits' => $t->benefits ?? [],
                'has_voting_rights' => $t->has_voting_rights,
                'board_eligible' => $t->board_eligible,
                'max_event_delegates' => $t->max_event_delegates,
                'max_active_opportunities' => $t->max_active_opportunities,
                'max_business_profiles' => $t->max_business_profiles,
                'directory_placement' => $t->directory_placement,
                'features' => $t->features ?? [],
            ])
            ->all());
    }

    /** Tiers a new applicant can choose (Honorary is conferred at the AGM, not applied for). */
    public function applicationTiers(): array
    {
        return array_values(array_filter($this->tiers(), fn ($t) => $t['class'] !== MembershipTier::CLASS_HONORARY));
    }

    public function registrationFee(): float
    {
        return (float) Setting::get('membership.registration_fee', 100);
    }

    public function planPeriod(): string
    {
        return (string) Setting::get('strategic_plan.period', '2027–2030');
    }

    /** Public chamber governance documents (Constitution, Strategic Plan, policies). */
    public function governanceDocuments(): array
    {
        return Cache::rememberForever('chamber.documents', fn () => PortalDocument::query()
            ->where('scope', 'chamber')
            ->where('category', 'Policy')
            ->where('is_public', true)
            ->orderByDesc('document_date')->orderBy('title')
            ->get()
            ->map(fn (PortalDocument $d) => [
                'title' => $d->title,
                'description' => $d->description,
                'url' => $this->publicUrl($d->file_path),
            ])
            ->all());
    }

    private function presentPillar(StrategicPillar $p): array
    {
        return [
            'slug' => $p->slug,
            'number' => $p->number,
            'title' => $p->title,
            'objective' => $p->objective,
            'tagline' => $p->tagline,
            'overview' => $p->summary,
            'heroImage' => $p->hero_image,
            'outcomes' => $p->outcomes ?? [],
            'initiatives' => collect($p->focus_areas ?? [])->map(fn ($f) => [
                'title' => $f['title'] ?? '',
                'description' => $f['description'] ?? '',
            ])->all(),
            'kpis' => $p->kpis ?? [],
            'progress' => (int) $p->progress,
            'is_cross_cutting' => $p->is_cross_cutting,
        ];
    }

    private function publicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/' . ltrim($path, '/');
    }
}
