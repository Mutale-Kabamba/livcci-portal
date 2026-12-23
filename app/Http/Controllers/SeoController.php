<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SecurityHeaders;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Services\ChamberContentService;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Thinker\JobModule\Models\JobListing;

/** sitemap.xml and robots.txt, with every URL built from APP_URL. */
class SeoController extends Controller
{
    public function sitemap(ChamberContentService $chamber): Response
    {
        $xml = Cache::remember('seo.sitemap', now()->addHour(), function () use ($chamber) {
            $urls = [];
            $add = function (string $path, $lastmod = null, string $freq = 'weekly', string $priority = '0.6') use (&$urls) {
                $urls[] = ['loc' => Seo::url($path), 'lastmod' => $lastmod?->toAtomString(), 'changefreq' => $freq, 'priority' => $priority];
            };

            $add('', null, 'daily', '1.0');
            foreach (['about', 'membership', 'events', 'opportunities', 'directory', 'news', 'sectors', 'leadership', 'strategic-goals', 'publications', 'contact'] as $path) {
                $add($path, null, in_array($path, ['events', 'opportunities', 'news'], true) ? 'daily' : 'monthly', '0.8');
            }

            foreach (ChamberEvent::query()->latest('event_date')->get(['slug', 'kind', 'updated_at']) as $event) {
                if (filled($event->slug)) {
                    $add(($event->isEvent() ? 'events/' : 'news/') . $event->slug, $event->updated_at, 'weekly', $event->isEvent() ? '0.7' : '0.5');
                }
            }

            foreach (JobListing::query()->published()->get(['slug', 'updated_at']) as $listing) {
                $add('opportunities/' . $listing->slug, $listing->updated_at, 'weekly', '0.6');
            }

            foreach (BusinessProfile::query()->where('is_active', true)->whereNotNull('slug')->get(['slug', 'updated_at']) as $profile) {
                $add('directory/' . $profile->slug, $profile->updated_at, 'monthly', '0.5');
            }

            foreach ($chamber->pillars() as $pillar) {
                $add('strategic-goals/' . $pillar['slug'], null, 'yearly', '0.4');
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $disallow = collect(SecurityHeaders::PRIVATE_PATHS)
            ->map(fn (string $p) => '/' . rtrim(str_replace('*', '', $p), '/'))
            ->unique()
            ->map(fn (string $p) => "Disallow: {$p}")
            ->implode("\n");

        $body = "User-agent: *\n{$disallow}\nDisallow: /webhooks/\n\nSitemap: " . Seo::url('sitemap.xml') . "\n";

        // Only the live site should be crawled: block everything on local and staging copies.
        if (! app()->isProduction()) {
            $body = "User-agent: *\nDisallow: /\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
