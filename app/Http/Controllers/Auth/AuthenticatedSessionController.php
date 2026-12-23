<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\BusinessProfile;
use App\Models\User;
use Database\Seeders\SimulatedYearSeeder;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the main LivCCI login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'canGoogleAuth' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
            'status' => session('status'),
            'demoAccounts' => $this->demoAccounts(),
        ]);
    }

    /**
     * Seeded demo logins (SimulatedYearSeeder), grouped for the login page picker.
     * Only when DEMO_LOGINS is on; never lists real accounts.
     *
     * @return array<int, array{group: string, accounts: array<int, array{email: string, password: string, label: string}>}>
     */
    private function demoAccounts(): array
    {
        if (! config('app.demo_logins')) {
            return [];
        }

        $staff = User::query()
            ->whereIn('email', ['secretariat@livcci.test', 'treasurer@livcci.test'])
            ->orderBy('email')->get()
            ->map(fn (User $u) => [
                'email' => $u->email,
                'password' => SimulatedYearSeeder::STAFF_PASSWORD,
                'label' => $u->name . ' · ' . Str::headline((string) $u->role),
            ])->all();

        $members = User::query()
            ->where('email', 'like', '%@example.com')
            ->with(['businessProfiles' => fn ($q) => $q->orderBy('id')])
            ->orderBy('name')->get()
            ->map(function (User $u) {
                $profiles = $u->businessProfiles;
                $first = $profiles->first();
                $business = $first?->company_name . ($profiles->count() > 1 ? ' +' . ($profiles->count() - 1) : '');

                return [
                    'email' => $u->email,
                    'password' => SimulatedYearSeeder::MEMBER_PASSWORD,
                    'label' => trim($u->name . ' · ' . $business, ' ·'),
                    'standing' => $first?->standing,
                    'standing_label' => $first?->standing_label,
                ];
            });

        $good = [BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY];
        $strip = fn ($rows) => $rows->map(fn ($r) => [
            'email' => $r['email'],
            'password' => $r['password'],
            'label' => $r['label'] . (in_array($r['standing'], $good, true) || ! $r['standing_label'] ? '' : ' (' . $r['standing_label'] . ')'),
        ])->values()->all();

        return array_values(array_filter([
            ['group' => 'Staff', 'accounts' => $staff],
            ['group' => 'Members', 'accounts' => $strip($members->filter(fn ($r) => in_array($r['standing'], $good, true)))],
            ['group' => 'Members in arrears or terminated', 'accounts' => $strip($members->reject(fn ($r) => in_array($r['standing'], $good, true)))],
        ], fn ($g) => $g['accounts'] !== []));
    }

    /**
     * Authenticate and perform a full-page redirect straight into the Filament portal.
     */
    public function store(LoginRequest $request): SymfonyResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $target = $user?->is_admin ? '/admin' : '/dashboard';

        if ($user && ($challenge = TwoFactorChallengeController::intercept($request, $user, $request->boolean('remember'), $target, inertia: true))) {
            return $challenge;
        }

        return Inertia::location($target);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
