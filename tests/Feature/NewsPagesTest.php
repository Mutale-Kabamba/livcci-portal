<?php

namespace Tests\Feature;

use App\Models\ChamberEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsPagesTest extends TestCase
{
    use RefreshDatabase;

    private function item(array $attrs = []): ChamberEvent
    {
        return ChamberEvent::create(array_merge([
            'title' => 'MSME Financial Management Workshop',
            'type' => 'Workshop',
            'event_date' => now()->addWeek()->toDateString(),
            'description' => "First paragraph.\n\nSecond paragraph.",
        ], $attrs));
    }

    public function test_each_item_gets_a_unique_address_from_its_title(): void
    {
        $a = $this->item();
        $b = $this->item();

        $this->assertSame('msme-financial-management-workshop', $a->slug);
        $this->assertSame('msme-financial-management-workshop-2', $b->slug);

        $a->update(['title' => 'Renamed workshop']);
        $this->assertSame('msme-financial-management-workshop', $a->fresh()->slug, 'Existing links keep working after a rename.');
    }

    public function test_an_item_has_its_own_page_with_related_items(): void
    {
        $event = $this->item(['external_link' => 'https://example.com/register']);
        $this->item(['title' => 'Chamber Launches New Member Portal', 'type' => 'News', 'event_date' => now()->subDay()->toDateString()]);

        $this->get('/news/' . $event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('NewsShow')
                ->where('event.title', 'MSME Financial Management Workshop')
                ->where('event.is_upcoming', true)
                ->where('event.external_link', 'https://example.com/register')
                ->has('related', 1)
                ->where('related.0.slug', 'chamber-launches-new-member-portal'));
    }

    public function test_unknown_items_return_not_found(): void
    {
        $this->get('/news/does-not-exist')->assertNotFound();
    }

    public function test_news_list_includes_each_items_address(): void
    {
        $this->item();

        $this->get('/news')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('events.0.slug', 'msme-financial-management-workshop'));
    }
}
