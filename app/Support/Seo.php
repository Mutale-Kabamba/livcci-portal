<?php

namespace App\Support;

use App\Http\Middleware\SecurityHeaders;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use Illuminate\Support\Str;
use Thinker\JobModule\Models\JobListing;

/**
 * Search and social-sharing data for public pages, shared to Inertia as the "seo" prop.
 * Rendered on the server in resources/views/app.blade.php and kept current on client-side
 * navigation by resources/js/Components/Site/SeoHead.vue.
 *
 * Every absolute URL is built from APP_URL.
 */
class Seo
{
    public const BRAND = 'LiVCCI';

    public const SITE_NAME = 'Livingstone Chamber of Commerce & Industry';

    public const DEFAULT_DESCRIPTION = 'The Livingstone Chamber of Commerce and Industry (LiVCCI) connects and represents businesses in Livingstone, Zambia: membership, business events, training, opportunities and a member business directory.';

    /** Titles and descriptions for the fixed public pages, by route name. */
    public const PAGES = [
        'home' => ['title' => null, 'description' => self::DEFAULT_DESCRIPTION],
        'about' => ['title' => 'About the Chamber', 'description' => 'Who we are: the Livingstone Chamber of Commerce and Industry, its vision, mission and history of promoting an enabling multi-sectoral business environment in Livingstone, Zambia.'],
        'sectors' => ['title' => 'Economic Sectors in Livingstone', 'description' => 'The key economic sectors LiVCCI supports in Livingstone and Southern Province: tourism and hospitality, agriculture, trade, manufacturing, construction, finance and more.'],
        'leadership' => ['title' => 'Board and Leadership', 'description' => 'Meet the LiVCCI board, office bearers, trustees and secretariat leading the Livingstone Chamber of Commerce and Industry.'],
        'membership' => ['title' => 'Membership Tiers and Fees', 'description' => 'Join the Livingstone Chamber of Commerce and Industry. Compare membership tiers, annual fees and benefits for individuals, MSMEs, corporates and institutions.'],
        'strategic-goals' => ['title' => 'Strategic Plan 2027–2030', 'description' => 'The LiVCCI strategic plan for 2027–2030: the pillars, objectives and initiatives guiding the Chamber\'s work for Livingstone businesses.'],
        'news' => ['title' => 'News and Updates', 'description' => 'The latest news, announcements and updates from the Livingstone Chamber of Commerce and Industry.'],
        'publications' => ['title' => 'Publications and Reports', 'description' => 'Download LiVCCI publications, reports, newsletters and documents for members and partners.'],
        'opportunities.index' => ['title' => 'Jobs, Tenders and Opportunities in Livingstone', 'description' => 'Current jobs, internships, tenders, grants, training and other opportunities from the Chamber and member businesses in Livingstone, Zambia.'],
        'events.index' => ['title' => 'Business Events in Livingstone, Zambia', 'description' => 'Upcoming LiVCCI business events, workshops, the MSME Expo and networking in Livingstone, Zambia. Book tickets online.'],
        'directory.index' => ['title' => 'Member Business Directory', 'description' => 'Find trusted Livingstone businesses: the LiVCCI member directory by sector, with contact details and profiles.'],
        'contact' => ['title' => 'Contact the Chamber', 'description' => 'Contact the Livingstone Chamber of Commerce and Industry: address, phone numbers, email and a message form.'],
    ];

    /** Defaults for the current request: the fixed-page entry if any, noindex for private pages. */
    public static function defaults(): array
    {
        $page = self::PAGES[request()->route()?->getName() ?? ''] ?? ['title' => null, 'description' => self::DEFAULT_DESCRIPTION];

        return self::make($page['title'], $page['description']);
    }

    public static function make(?string $title, ?string $description = null, array $extra = []): array
    {
        $private = request()->is(...SecurityHeaders::PRIVATE_PATHS);

        return array_merge([
            'title' => $title,
            'full_title' => $title ? $title . ' | ' . self::BRAND : self::SITE_NAME . ' (' . self::BRAND . ')',
            'description' => self::clean($description ?: self::DEFAULT_DESCRIPTION),
            'canonical' => self::url(request()->path()),
            'image' => self::url('images/og-default.jpg'),
            'type' => 'website',
            'robots' => $private ? 'noindex, nofollow' : 'index, follow',
            'site_name' => self::SITE_NAME,
            'json_ld' => $private ? [] : [self::organization()],
        ], $extra, isset($extra['json_ld']) ? ['json_ld' => $private ? [] : [self::organization(), ...$extra['json_ld']]] : []);
    }

    // ── Detail pages ────────────────────────────────────────────

    public static function event(ChamberEvent $event): array
    {
        $start = $event->starts_at ?? $event->event_date;
        $end = $event->ends_at ?? $event->event_end_date;
        $offers = $event->relationLoaded('ticketTypes') ? $event->ticketTypes : collect();

        $ld = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => self::clean($event->description, 300),
            'startDate' => $start?->toIso8601String(),
            'endDate' => $end?->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'image' => self::image($event->image_url),
            'url' => self::url('events/' . $event->slug),
            'location' => [
                '@type' => 'Place',
                'name' => $event->venue ?: 'Livingstone',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Livingstone', 'addressCountry' => 'ZM'],
            ],
            'organizer' => [
                '@type' => 'Organization',
                'name' => $event->partner_name ?: self::SITE_NAME,
                'url' => self::url(''),
            ],
            'offers' => $offers->isNotEmpty() ? $offers->map(fn ($t) => array_filter([
                '@type' => 'Offer',
                'name' => $t->name ?? null,
                'price' => number_format((float) ($t->price ?? 0), 2, '.', ''),
                'priceCurrency' => 'ZMW',
                'url' => self::url('events/' . $event->slug),
                'availability' => 'https://schema.org/InStock',
            ]))->values()->all() : null,
        ]);

        return self::make(
            $event->title . ($start ? ' – ' . $start->format('j M Y') : ''),
            $event->description,
            ['image' => self::image($event->image_url), 'type' => 'website', 'json_ld' => [$ld]],
        );
    }

    public static function news(ChamberEvent $event): array
    {
        $ld = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => Str::limit($event->title, 110, ''),
            'description' => self::clean($event->description, 300),
            'image' => self::image($event->image_url),
            'datePublished' => ($event->event_date ?? $event->created_at)?->toIso8601String(),
            'dateModified' => $event->updated_at?->toIso8601String(),
            'mainEntityOfPage' => self::url('news/' . $event->slug),
            'publisher' => self::organization(withContext: false),
        ]);

        return self::make($event->title, $event->description, ['image' => self::image($event->image_url), 'type' => 'article', 'json_ld' => [$ld]]);
    }

    public static function opportunity(JobListing $listing): array
    {
        $organisation = $listing->organization ?: self::SITE_NAME;
        $extra = ['image' => self::image($listing->image_path ? PublicFile::url($listing->image_path) : null)];

        // Google only accepts JobPosting for actual jobs, internships and graduate programmes.
        if (in_array($listing->opportunity_type, ['job', 'internship', 'graduate_program'], true)) {
            $extra['json_ld'] = [array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'JobPosting',
                'title' => $listing->title,
                'description' => (string) ($listing->description ?: $listing->summary),
                'datePosted' => ($listing->approved_at ?? $listing->created_at)?->toDateString(),
                'validThrough' => $listing->deadline ? \Illuminate\Support\Carbon::parse($listing->deadline)->endOfDay()->toIso8601String() : null,
                'employmentType' => $listing->opportunity_type === 'internship' ? 'INTERN' : 'FULL_TIME',
                'hiringOrganization' => ['@type' => 'Organization', 'name' => $organisation],
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => ['@type' => 'PostalAddress', 'addressLocality' => $listing->location ?: 'Livingstone', 'addressCountry' => 'ZM'],
                ],
                'url' => self::url('opportunities/' . $listing->slug),
            ])];
        }

        return self::make($listing->title . ' – ' . $organisation, $listing->summary ?: $listing->description, $extra);
    }

    public static function business(BusinessProfile $profile): array
    {
        $ld = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $profile->company_name,
            'description' => self::clean($profile->short_description ?: $profile->description, 300),
            'image' => self::image($profile->logo_url),
            'logo' => self::image($profile->logo_url),
            'url' => self::url('directory/' . $profile->slug),
            'sameAs' => $profile->website_url ?: null,
            'telephone' => $profile->phone ?: null,
            'email' => $profile->contact_email ?: null,
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $profile->address ?: null, 'addressLocality' => 'Livingstone', 'addressCountry' => 'ZM'],
            'memberOf' => ['@type' => 'Organization', 'name' => self::SITE_NAME],
        ]);

        return self::make(
            $profile->company_name . ' – Livingstone Business Directory',
            $profile->short_description ?: $profile->description ?: "{$profile->company_name} is a member of the Livingstone Chamber of Commerce and Industry.",
            ['image' => self::image($profile->logo_url), 'json_ld' => [$ld]],
        );
    }

    /** @param  array{title: string, tagline?: ?string, overview?: ?string, objective?: ?string}  $goal */
    public static function goal(array $goal): array
    {
        return self::make($goal['title'] . ' – Strategic Plan', $goal['tagline'] ?? $goal['objective'] ?? $goal['overview'] ?? null);
    }

    // ── Helpers ─────────────────────────────────────────────────

    public static function organization(bool $withContext = true): array
    {
        return array_filter([
            '@context' => $withContext ? 'https://schema.org' : null,
            '@type' => 'Organization',
            'name' => self::SITE_NAME,
            'alternateName' => self::BRAND,
            'url' => self::url(''),
            'logo' => self::url('images/logo.png'),
            'email' => 'livcci2019@gmail.com',
            'telephone' => '+260977105068',
            'address' => ['@type' => 'PostalAddress', 'postOfficeBoxNumber' => '4037', 'addressLocality' => 'Livingstone', 'addressRegion' => 'Southern Province', 'addressCountry' => 'ZM'],
        ]);
    }

    /** Absolute URL on APP_URL. */
    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/') . ($path === '' || $path === '/' ? '/' : '/' . ltrim($path, '/'));
    }

    /** Absolute image URL, or the default sharing image. */
    public static function image(?string $url): string
    {
        if (blank($url)) {
            return self::url('images/og-default.jpg');
        }

        return str_starts_with($url, 'http') ? $url : self::url($url);
    }

    /** Plain text from HTML or markdown, trimmed to a search-snippet length. */
    public static function clean(?string $text, int $limit = 160): string
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5);
        $text = trim(preg_replace('/\s+/', ' ', str_replace(['#', '*', '_', '`'], '', $text)));

        return Str::limit($text, $limit - 1, '…');
    }
}
