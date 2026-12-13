<?php

namespace Tests\Feature;

use App\Models\StrategicPillar;
use App\Services\ChamberContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StrategicPlanPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pillars_are_shown_even_when_none_have_been_added(): void
    {
        $this->assertSame(0, StrategicPillar::count());
        ChamberContentService::flush();

        $this->get('/strategic-goals')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('pillars', 5)
                ->where('pillars.0.slug', 'public-policy-influencing')
                ->where('pillars.4.is_cross_cutting', true));

        $this->get('/strategic-goals/msme-competitiveness')->assertOk();
    }

    public function test_admin_pillars_replace_the_defaults(): void
    {
        StrategicPillar::create(['slug' => 'only-pillar', 'title' => 'Only pillar', 'is_active' => true]
            + collect(\App\Support\StrategicPlanDefaults::pillars()[0])->except(['slug', 'title'])->all());
        ChamberContentService::flush();

        $this->get('/strategic-goals')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('pillars', 1)
                ->where('pillars.0.slug', 'only-pillar'));
    }
}
