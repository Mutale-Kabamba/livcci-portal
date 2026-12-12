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
}
