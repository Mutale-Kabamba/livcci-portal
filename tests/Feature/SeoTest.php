<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://livcci.example']);
        Cache::flush();
    }

    public function test_public_pages_render_meta_tags_on_the_server(): void
    {
        $html = $this->get('/events')->assertOk()->getContent();

        $this->assertStringContainsString('<title inertia>Business Events in Livingstone, Zambia | LiVCCI</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Upcoming LiVCCI business events', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://livcci.example/events"', $html);
        $this->assertStringContainsString('<meta property="og:image" content="https://livcci.example/images/og-default.jpg"', $html);
        $this->assertStringContainsString('"@type":"Organization"', $html);
        $this->assertStringContainsString('content="index, follow"', $html);
    }

    public function test_event_page_has_event_structured_data(): void
    {
        $event = ChamberEvent::create([
            'title' => 'MSME Expo 2027', 'type' => 'Event', 'kind' => ChamberEvent::KIND_CHAMBER, 'slug' => 'msme-expo-2027',
            'description' => 'Three days of exhibitions.', 'event_date' => now()->addMonth()->toDateString(),
            'starts_at' => now()->addMonth()->setTime(9, 0), 'venue' => 'Livingstone Showgrounds',
        ]);

        $html = $this->get('/events/' . $event->slug)->assertOk()->getContent();

        $this->assertStringContainsString('"@type":"Event"', $html);
        $this->assertStringContainsString('"name":"Livingstone Showgrounds"', $html);
        $this->assertStringContainsString('MSME Expo 2027 – ', $html);
    }

    public function test_private_pages_are_noindex_without_structured_data(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('content="noindex, nofollow"', $html);
        $this->assertStringNotContainsString('application/ld+json', $html);
    }

    public function test_sitemap_lists_public_pages_and_records(): void
    {
        ChamberEvent::create(['title' => 'Breakfast', 'type' => 'Event', 'kind' => ChamberEvent::KIND_CHAMBER, 'slug' => 'breakfast', 'description' => 'Networking.', 'event_date' => now()->toDateString()]);
        $visible = BusinessProfile::factory()->create(['is_active' => true]);
        $hidden = BusinessProfile::factory()->create(['is_active' => false]);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('<loc>https://livcci.example/</loc>', $xml);
        $this->assertStringContainsString('<loc>https://livcci.example/events/breakfast</loc>', $xml);
        $this->assertStringContainsString('<loc>https://livcci.example/directory/' . $visible->slug . '</loc>', $xml);
        $this->assertStringNotContainsString('/directory/' . $hidden->slug . '<', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
    }

    public function test_robots_blocks_private_areas_and_names_the_sitemap_in_production(): void
    {
        $this->app['env'] = 'production';

        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /dashboard', $body);
        $this->assertStringContainsString('Sitemap: https://livcci.example/sitemap.xml', $body);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->assertStringContainsString("Disallow: /\n", $this->get('/robots.txt')->getContent());
    }

    public function test_route_list_in_pages_leaves_out_admin_and_webhook_routes(): void
    {
        $html = $this->get('/contact')->getContent();

        $this->assertStringNotContainsString('webhooks.lenco', $html);
        $this->assertStringNotContainsString('filament.admin', $html);
    }

    public function test_user_secrets_are_never_shared_with_pages(): void
    {
        $user = User::factory()->create();
        $user->saveAppAuthenticationSecret('SECRETSECRET');

        $this->actingAs($user)->get('/contact')->assertDontSee('SECRETSECRET')->assertDontSee('app_authentication_secret');
    }
}
