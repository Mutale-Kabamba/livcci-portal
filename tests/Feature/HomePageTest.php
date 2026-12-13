<?php

namespace Tests\Feature;

use App\Models\BoardMember;
use App\Services\ChamberContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_the_current_president_and_the_pillar_slides(): void
    {
        BoardMember::create(['name' => 'Banwell Mwila', 'position' => 'president', 'is_active' => true, 'sort' => 0]);
        ChamberContentService::flush();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('president', 'Banwell Mwila')
                ->has('pillars', 5));
    }

    public function test_home_works_without_a_president(): void
    {
        ChamberContentService::flush();

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('president', null));
    }

    public function test_statements_slider_lists_leaders_before_members_and_hides_inactive(): void
    {
        $business = \App\Models\BusinessProfile::factory()->approved()->create(['company_name' => 'Falls Digital Studio', 'is_active' => true]);
        \App\Models\Statement::create(['kind' => 'member', 'name' => 'Mary Phiri', 'role' => 'Director', 'business_profile_id' => $business->id, 'message' => "Para one.\n\nPara two.", 'sort' => 0]);
        \App\Models\Statement::create(['kind' => 'leader', 'name' => 'Banwell Mwila', 'role' => 'President – LivCCI', 'message' => 'Welcome.', 'sort' => 5]);
        \App\Models\Statement::create(['kind' => 'member', 'name' => 'Hidden Person', 'message' => 'Hidden.', 'is_active' => false]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('statements', 2)
            ->where('statements.0.name', 'Banwell Mwila')
            ->where('statements.1.organisation', 'Falls Digital Studio')
            ->where('statements.1.business_slug', $business->slug)
            ->where('statements.1.paragraphs', ['Para one.', 'Para two.']));
    }
}
