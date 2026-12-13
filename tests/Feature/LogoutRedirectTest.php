<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Signing out from anywhere lands on the public website. */
class LogoutRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_and_site_logout_go_to_the_website(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)->post('/admin/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->actingAs($member)->post('/dashboard/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->actingAs($member)->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
