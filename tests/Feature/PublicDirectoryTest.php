<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public member directory lists only businesses that are currently listed (is_active).
 * An unlisted business page is visible only to its owner and to admins.
 */
class PublicDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_lists_only_active_businesses(): void
    {
        $listed = BusinessProfile::factory()->approved()->create(['is_active' => true]);
        BusinessProfile::factory()->create(['is_active' => false]);
        BusinessProfile::factory()->suspended()->create(['is_active' => false]);

        $this->get(route('directory.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('BusinessProfile/Index')
                ->has('profiles', 1)
                ->where('profiles.0.id', $listed->id));
    }

    public function test_anyone_can_view_an_active_business(): void
    {
        $profile = BusinessProfile::factory()->approved()->create(['is_active' => true]);

        $this->get(route('directory.show', $profile))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('BusinessProfile/Show')
                ->where('businessProfile.id', $profile->id));
    }

    public function test_public_page_does_not_expose_private_fields(): void
    {
        $profile = BusinessProfile::factory()->approved()->create([
            'is_active' => true,
            'total_paid' => 1800,
            'social_links' => ['facebook' => 'https://facebook.com/x', 'bad' => 'javascript:alert(1)'],
        ]);

        $this->get(route('directory.show', $profile))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->missing('businessProfile.user')
                ->missing('businessProfile.user_id')
                ->missing('businessProfile.tpin')
                ->missing('businessProfile.total_paid')
                ->missing('businessProfile.invoice_pdf_path')
                ->missing('businessProfile.verification_feedback')
                ->where('businessProfile.social_links', ['facebook' => 'https://facebook.com/x']));
    }

    public function test_guests_and_other_members_cannot_view_an_unlisted_business(): void
    {
        $profile = BusinessProfile::factory()->create(['is_active' => false]);

        $this->get(route('directory.show', $profile))->assertForbidden();
        $this->actingAs(User::factory()->create())
            ->get(route('directory.show', $profile))
            ->assertForbidden();
    }

    public function test_owner_and_admin_can_view_an_unlisted_business(): void
    {
        $profile = BusinessProfile::factory()->create(['is_active' => false]);

        $this->actingAs($profile->user)->get(route('directory.show', $profile))->assertOk();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('directory.show', $profile))
            ->assertOk();
    }
}
