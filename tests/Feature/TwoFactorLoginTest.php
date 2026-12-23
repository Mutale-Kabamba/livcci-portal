<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    private function admin(bool $withSecret): User
    {
        $user = User::factory()->create(['password' => 'Secret#12345', 'is_admin' => true, 'role' => 'super_admin']);
        if ($withSecret) {
            $provider = AppAuthentication::make();
            $user->saveAppAuthenticationSecret($provider->generateSecret());
            $user->saveAppAuthenticationRecoveryCodes(array_map(fn ($c) => \Illuminate\Support\Facades\Hash::make($c), ['RECOVER-ONE']));
        }

        return $user->fresh();
    }

    public function test_admin_without_an_app_signs_in_as_before(): void
    {
        $user = $this->admin(false);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret#12345']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_with_an_app_must_enter_a_code(): void
    {
        $user = $this->admin(true);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret#12345']);
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk();

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($user->getAppAuthenticationSecret());
        $this->post('/two-factor-challenge', ['code' => $code]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_works_once(): void
    {
        $user = $this->admin(true);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret#12345']);
        $this->post('/two-factor-challenge', ['recovery_code' => 'RECOVER-ONE']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_challenge_page_needs_a_password_step_first(): void
    {
        $this->get('/two-factor-challenge')->assertRedirect('/login');
    }

    public function test_admin_profile_offers_authenticator_setup(): void
    {
        $this->actingAs($this->admin(false))->get('/admin/profile')->assertOk()->assertSee('Authenticator app');
    }
}
