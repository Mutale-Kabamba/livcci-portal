<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar_url',
    ];

    /**
     * Access fields set only on purpose (forceFill), never from request data:
     * 'is_admin' and 'role' are deliberately not fillable.
     */
    public const ACCESS_FIELDS = ['is_admin', 'role'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'can_switch_roles' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    // ── Optional two-factor login (authenticator app), set up from the admin profile page ──

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return ?array<string> */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  ?array<string>  $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    /** Admins who set up an authenticator app must enter a code after their password. */
    public function requiresTwoFactorChallenge(): bool
    {
        return (bool) $this->is_admin && filled($this->app_authentication_secret);
    }

    /**
     * Roles a test account can switch between. 'member' means no admin access.
     * Not fillable on purpose: can_switch_roles is only set from the console.
     */
    public const SWITCHABLE_ROLES = [
        'super_admin' => 'Super admin',
        'secretariat' => 'Secretariat',
        'treasurer' => 'Treasurer',
        'media' => 'Media & communications',
        'events' => 'Events manager',
        'member' => 'Member',
    ];

    /** Roles with full finance rights. The Treasurer replaced the Finance officer; the old names still work. */
    public const FINANCE_ROLES = ['treasurer', 'finance', 'finance_officer'];

    public function currentSwitchRole(): string
    {
        if (! $this->is_admin) {
            return 'member';
        }

        return array_key_exists($this->roleKey(), self::SWITCHABLE_ROLES) ? $this->roleKey() : 'super_admin';
    }

    public function switchRole(string $role): void
    {
        abort_unless($this->can_switch_roles && array_key_exists($role, self::SWITCHABLE_ROLES), 403);

        $this->forceFill([
            'role' => $role === 'member' ? null : $role,
            'is_admin' => $role !== 'member',
        ])->save();
    }

    public function roleKey(): string
    {
        return strtolower((string) ($this->role ?? ''));
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_admin && in_array($this->roleKey(), ['super_admin', 'super admin', ''], true)
            || $this->roleKey() === 'super_admin';
    }

    public function hasRole(string $role): bool
    {
        return $this->roleKey() === strtolower($role);
    }

    public function hasAnyRole(array $roles): bool
    {
        $role = $this->roleKey();
        $normalized = array_map(static fn ($value) => strtolower((string) $value), $roles);
        return in_array($role, $normalized, true);
    }

    public function businessProfile()
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function businessProfiles()
    {
        return $this->hasMany(BusinessProfile::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyMemberEmail());
    }

    public function sendEmailVerificationReminder(): void
    {
        $this->notify(new \App\Notifications\VerifyMemberEmail(isReminder: true));
    }

    public function needsEmailVerification(): bool
    {
        return ! $this->is_admin && ! $this->hasVerifiedEmail();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return (bool) $this->is_admin;
        }

        return true;
    }
}
