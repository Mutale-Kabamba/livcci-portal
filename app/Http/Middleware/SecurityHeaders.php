<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for every web response, plus "noindex" on private areas
 * (admin, member portal, sign-in pages, signed order and ticket links, private files).
 *
 * The Content-Security-Policy is sent as Report-Only by default (CSP_ENFORCE=false) so it can be
 * checked in the browser console before it is enforced.
 */
class SecurityHeaders
{
    /** Paths that must never appear in search results. */
    public const PRIVATE_PATHS = [
        'admin', 'admin/*', 'dashboard', 'dashboard/*', 'portal', 'admin-portal',
        'login', 'register', 'forgot-password', 'reset-password', 'reset-password/*',
        'verify-email', 'verify-email/*', 'confirm-password', 'two-factor-challenge',
        'files/*', 'event-desk/*', 'my-tickets/*', 'events/orders/*', 'events/t/*', 'opportunities/track',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self "https://pay.lenco.co" "https://pay.sandbox.lenco.co")');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $headers->has('Content-Security-Policy') && ! $headers->has('Content-Security-Policy-Report-Only')) {
            $headers->set(config('app.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $this->csp());
        }

        if ($request->is(...self::PRIVATE_PATHS)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /** Sources the site actually uses today: Vite, Livewire/Alpine, Bunny fonts, Lenco checkout, Google Maps. */
    private function csp(): string
    {
        $lenco = 'https://pay.lenco.co https://pay.sandbox.lenco.co https://*.lenco.co';
        $dev = app()->isLocal() ? ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173 ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$lenco}{$dev}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net{$dev}",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            "connect-src 'self' {$lenco}{$dev}",
            "frame-src 'self' {$lenco} https://www.google.com https://maps.google.com",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' {$lenco} https://accounts.google.com",
        ]);
    }
}
