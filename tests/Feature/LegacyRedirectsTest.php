<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Profile and business pages moved into the Filament member portal. The old URLs
 * (still linked from emails and bookmarks) must send signed-in users to the new pages.
 */
class LegacyRedirectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_urls_redirect_into_the_member_portal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertRedirect('/dashboard/profile');
        $this->actingAs($user)->get('/directory/join')->assertRedirect('/dashboard/my-businesses');
        $this->actingAs($user)->get('/directory/edit')->assertRedirect('/dashboard/my-businesses');
        $this->actingAs($user)->get('/portal')->assertRedirect('/dashboard');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_apply_page_is_open_to_guests(): void
    {
        $this->get('/apply')->assertOk();
    }

    public function test_signed_in_members_are_sent_from_apply_to_their_businesses(): void
    {
        $user = User::factory()->create();

        // Plain request: an ordinary redirect.
        $this->actingAs($user)->get('/apply')->assertRedirect('/dashboard/my-businesses');

        // Inertia link click: 409 + X-Inertia-Location, so the browser does a full page load
        // instead of showing the Filament portal inside a modal.
        $version = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request());
        $this->actingAs($user)->get('/apply', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/dashboard/my-businesses');
    }
}
