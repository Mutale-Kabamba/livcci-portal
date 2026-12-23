<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Second login step for admins who turned on an authenticator app (admin profile page).
 * The password step parks the user here, signed out, until a valid code or recovery code is given.
 */
class TwoFactorChallengeController extends Controller
{
    private const SESSION_KEY = 'two_factor.login';

    private const MINUTES = 5;

    /**
     * Called after the password (or Google) check. Returns the response that starts the challenge,
     * or null when this user doesn't need one.
     */
    public static function intercept(Request $request, User $user, bool $remember, string $target, bool $inertia = false): ?SymfonyResponse
    {
        if (! $user->requiresTwoFactorChallenge()) {
            return null;
        }

        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
            'target' => $target,
            'at' => now()->timestamp,
        ]);

        $url = route('two-factor.challenge');

        return $inertia ? Inertia::location($url) : redirect($url);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->with('status', 'Your sign-in timed out. Please enter your password again.');
        }

        $provider = AppAuthentication::make()->recoverable();
        $valid = filled($data['code'] ?? null)
            ? $provider->verifyCode(preg_replace('/\s+/', '', (string) $data['code']), $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true)
            : $provider->verifyRecoveryCode(trim((string) $data['recovery_code']), $user);

        if (! $valid) {
            return back()->withErrors(filled($data['code'] ?? null)
                ? ['code' => 'That code is not valid. Check the time on your phone and try the newest code.']
                : ['recovery_code' => 'That recovery code is not valid.']);
        }

        $pending = $request->session()->pull(self::SESSION_KEY);
        Auth::guard('web')->login($user, (bool) $pending['remember']);
        $request->session()->regenerate();

        return Inertia::location($pending['target']);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        if (! $pending || now()->timestamp - (int) $pending['at'] > self::MINUTES * 60) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::find($pending['id']);

        return $user?->requiresTwoFactorChallenge() ? $user : null;
    }
}
