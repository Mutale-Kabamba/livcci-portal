<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function tester(): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'is_admin' => true, 'role' => 'super_admin']);
        $user->forceFill(['can_switch_roles' => true])->save();

        return $user;
    }

    public function test_test_account_can_switch_through_every_role(): void
    {
        $user = $this->tester();

        $this->actingAs($user)->post('/switch-role', ['role' => 'treasurer'])->assertRedirect('/admin');
        $user->refresh();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Gate::forUser($user)->allows('manage_finance'));
        $this->assertFalse(Gate::forUser($user)->allows('manage_members'));

        $this->actingAs($user)->post('/switch-role', ['role' => 'secretariat']);
        $this->assertTrue(Gate::forUser($user->refresh())->allows('manage_members'));
        $this->assertFalse(Gate::forUser($user)->allows('manage_finance'));

        $this->actingAs($user)->post('/switch-role', ['role' => 'media']);
        $this->assertTrue(Gate::forUser($user->refresh())->allows('manage_content'));

        $this->actingAs($user)->post('/switch-role', ['role' => 'member'])->assertRedirect('/dashboard');
        $user->refresh();
        $this->assertFalse($user->is_admin);
        $this->assertSame('member', $user->currentSwitchRole());
        $this->actingAs($user)->get('/admin')->assertForbidden();

        $this->actingAs($user)->post('/switch-role', ['role' => 'super_admin'])->assertRedirect('/admin');
        $this->assertTrue($user->refresh()->isSuperAdmin());
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('liv-role-switch', false);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('liv-role-switch', false);
    }

    public function test_ordinary_users_cannot_switch_roles_or_see_the_switcher(): void
    {
        $member = User::factory()->create(['email_verified_at' => now(), 'is_admin' => false]);

        $this->actingAs($member)->post('/switch-role', ['role' => 'super_admin'])->assertForbidden();
        $this->assertFalse($member->refresh()->is_admin);
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertDontSee('liv-role-switch', false);

        $admin = User::factory()->create(['email_verified_at' => now(), 'is_admin' => true, 'role' => 'treasurer']);
        $this->actingAs($admin)->post('/switch-role', ['role' => 'super_admin'])->assertForbidden();
        $this->assertSame('treasurer', $admin->refresh()->role);
    }

    public function test_switch_flag_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Secret#12345', 'can_switch_roles' => true]);

        $this->assertFalse((bool) $user->fresh()->can_switch_roles);
    }

    public function test_unknown_role_is_rejected(): void
    {
        $user = $this->tester();

        $this->actingAs($user)->post('/switch-role', ['role' => 'owner'])->assertSessionHasErrors('role');
        $this->assertSame('super_admin', $user->refresh()->role);
    }
}
