<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_send_security_headers_and_stay_indexable(): void
    {
        $response = $this->get('/contact')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
        $response->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_private_areas_are_marked_noindex(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $this->actingAs($admin)->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_csp_can_be_enforced(): void
    {
        config(['app.csp_enforce' => true]);

        $response = $this->get('/contact');
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_admin_access_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Secret#12345', 'is_admin' => true, 'role' => 'super_admin']);

        $this->assertFalse((bool) $user->fresh()->is_admin);
        $this->assertNull($user->fresh()->role);
    }

    public function test_registration_and_password_reset_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => "nobody{$i}@example.com"]);
        }
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/apply', []);
        }
        $this->post('/apply', [])->assertStatus(429);
    }
}
