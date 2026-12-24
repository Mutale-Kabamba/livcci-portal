<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows unverified members into the Member Portal dashboard and profile page so they
 * can see their verification status and resend the link, while blocking direct access
 * to all other Member Portal resources until their email is verified.
 */
class EnsureMemberEmailVerified
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = [
        'filament.member.pages.dashboard',
        'filament.member.auth.profile',
        'filament.member.auth.logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'needsEmailVerification') || ! $user->needsEmailVerification()) {
            return $next($request);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');

        if (in_array($routeName, self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        Notification::make()
            ->title('Verify your email address first')
            ->body('We sent a verification link to ' . $user->email . '. Verify your email to unlock all Member Portal resources.')
            ->warning()
            ->send();

        return redirect()->route('filament.member.pages.dashboard');
    }
}
