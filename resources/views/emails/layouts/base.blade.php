@php
    $themes = [
        'brand' => [
            'canvas' => '#EDF4FC',
            'accent' => '#1D2A68',
            'button' => '#1D2A68',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#1D2A68',
            'muted' => '#475569',
            'divider' => '#D4E4F7',
        ],
        'success' => [
            'canvas' => '#E8F8F1',
            'accent' => '#0F4C3A',
            'button' => '#0F4C3A',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#0F4C3A',
            'muted' => '#3B5E53',
            'divider' => '#C6EBD9',
        ],
        'warning' => [
            'canvas' => '#FEF6E4',
            'accent' => '#78350F',
            'button' => '#B45309',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#B45309',
            'muted' => '#6B4F2B',
            'divider' => '#F6DFB1',
        ],
        'danger' => [
            'canvas' => '#FEF0F0',
            'accent' => '#881337',
            'button' => '#B91C1C',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#B91C1C',
            'muted' => '#6E3B46',
            'divider' => '#F8D1D1',
        ],
        'event' => [
            'canvas' => '#EEF2FF',
            'accent' => '#1E3A8A',
            'button' => '#1876C3',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#1E3A8A',
            'muted' => '#475569',
            'divider' => '#D6DFFE',
        ],
        'neutral' => [
            'canvas' => '#F1F5F9',
            'accent' => '#1D2A68',
            'button' => '#1D2A68',
            'badgeBg' => '#FFFFFF',
            'badgeBorder' => '#1D2A68',
            'muted' => '#475569',
            'divider' => '#DCE3EC',
        ],
    ];

    $themeKey = $theme ?? 'brand';
    $t = $themes[$themeKey] ?? $themes['brand'];

    $logoFile = public_path('images/logo-email.png');
    if (! is_file($logoFile)) {
        $logoFile = public_path('images/logo.png');
    }
    $logoSrc = (isset($message) && is_object($message) && method_exists($message, 'embed') && is_file($logoFile))
        ? $message->embed($logoFile)
        : asset('images/logo-email.png');
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'LivCCI')</title>
    <style>
        @media only screen and (max-width: 480px) {
            .email-outer { padding: 12px 6px !important; }
            .email-card-wrap { padding: 0 12px !important; }
            .email-card-body { padding: 20px 16px !important; }
            .email-hero { padding: 16px 18px 18px 18px !important; }
            .email-heading { font-size: 23px !important; }
            .email-after-card { padding: 16px 18px 2px 18px !important; font-size: 12px !important; }
            .email-footer { padding: 12px 14px 18px 14px !important; }
            .email-footer-inner { padding-top: 12px !important; }
            .email-footer-links { margin-bottom: 6px !important; font-size: 11px !important; }
            .email-footer-address { display: none !important; }
            .email-footer-meta { font-size: 10.5px !important; line-height: 1.4 !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;-webkit-font-smoothing:antialiased;">
@hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;mso-hide:all;">@yield('preheader')&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;</div>
@endif

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" class="email-outer" style="background-color:#f8fafc;padding:24px 12px;">
    <tr>
        <td align="center">
            {{-- Tinted Outer Canvas --}}
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;width:100%;background-color:{{ $t['canvas'] }};border-radius:20px;overflow:hidden;">
                {{-- Centered Brand Row --}}
                <tr>
                    <td align="center" style="padding:26px 24px 6px 24px;">
                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
                            <tr>
                                <td valign="middle" style="padding-right:10px;">
                                    <img src="{{ $logoSrc }}" alt="LivCCI" width="38" height="38" style="display:block;width:38px;height:38px;border:0;outline:none;">
                                </td>
                                <td valign="middle">
                                    <span style="font-size:21px;font-weight:800;color:{{ $t['accent'] }};letter-spacing:-0.4px;">LivCCI</span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Centered Framed Badge + Headline + Subtitle --}}
                <tr>
                    <td align="center" class="email-hero" style="padding:18px 34px 22px 34px;text-align:center;">
                        @hasSection('badge')
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto 18px auto;">
                                <tr>
                                    <td style="padding:8px 20px;background-color:{{ $t['badgeBg'] }};border:2px solid {{ $t['badgeBorder'] }};border-radius:10px;font-size:12px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:{{ $t['accent'] }};text-align:center;">
                                        @yield('badge')
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <h1 class="email-heading" style="margin:0;font-size:28px;font-weight:800;line-height:1.25;letter-spacing:-0.4px;color:{{ $t['accent'] }};text-align:center;">@yield('heading')</h1>

                        @hasSection('subheading')
                            <p style="margin:10px auto 0 auto;max-width:440px;font-size:14px;line-height:1.6;color:{{ $t['muted'] }};text-align:center;">@yield('subheading')</p>
                        @endif
                    </td>
                </tr>

                {{-- Floating Crisp White Content Card (Centered) --}}
                <tr>
                    <td align="center" class="email-card-wrap" style="padding:0 28px;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#ffffff;border-radius:16px;box-shadow:0 4px 18px rgba(15,23,42,0.04);">
                            <tr>
                                <td align="center" class="email-card-body" style="padding:28px 30px;font-size:15px;line-height:1.65;color:#1e293b;text-align:center;">
                                    @yield('content')
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Below-Card Reassurance / Footnote --}}
                @hasSection('after_card')
                    <tr>
                        <td align="center" class="email-after-card" style="padding:20px 32px 4px 32px;font-size:13px;line-height:1.55;color:{{ $t['muted'] }};text-align:center;">
                            @yield('after_card')
                        </td>
                    </tr>
                @endif

                {{-- Uniform Compact Footer --}}
                <tr>
                    <td align="center" class="email-footer" style="padding:18px 24px 24px 24px;text-align:center;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-top:1px solid #cbd5e1;">
                            <tr>
                                <td align="center" class="email-footer-inner" style="padding-top:14px;text-align:center;">
                                    <p class="email-footer-links" style="margin:0 0 8px 0;font-size:12px;line-height:1.4;color:#1D2A68;">
                                        <a href="{{ url('/dashboard') }}" style="color:#1D2A68;text-decoration:none;font-weight:600;">Portal</a>
                                        <span style="color:#94a3b8;padding:0 4px;">&middot;</span>
                                        <a href="{{ url('/directory') }}" style="color:#1D2A68;text-decoration:none;font-weight:600;">Directory</a>
                                        <span style="color:#94a3b8;padding:0 4px;">&middot;</span>
                                        <a href="{{ url('/events') }}" style="color:#1D2A68;text-decoration:none;font-weight:600;">Events</a>
                                        <span style="color:#94a3b8;padding:0 4px;">&middot;</span>
                                        <a href="{{ url('/contact') }}" style="color:#1D2A68;text-decoration:none;font-weight:600;">Contact</a>
                                    </p>

                                    <p class="email-footer-meta" style="margin:0 0 3px 0;font-size:11px;line-height:1.45;color:#475569;">
                                        <span class="email-footer-address">PO Box 4037, Livingstone &middot; </span><a href="mailto:livcci2019@gmail.com" style="color:#1D2A68;text-decoration:underline;font-weight:600;">livcci2019@gmail.com</a>
                                    </p>
                                    <p class="email-footer-meta" style="margin:0 0 6px 0;font-size:11px;line-height:1.45;color:#475569;">
                                        +260 977 105068 | +260 977 885959
                                    </p>
                                    <p class="email-footer-meta" style="margin:0 0 2px 0;font-size:11px;line-height:1.35;color:#64748b;">
                                        &copy; {{ date('Y') }} LivCCI
                                    </p>
                                    <p class="email-footer-meta" style="margin:0;font-size:11px;line-height:1.35;color:#64748b;">
                                        Powered by <a href="https://www.oristudiozm.com" target="_blank" rel="noopener noreferrer" style="color:#1D2A68;text-decoration:underline;font-weight:600;">Ori Studio Limited</a>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
