<?php

namespace App\Providers\Filament;

use App\Filament\Member\Widgets\MemberStatsOverview;
use App\Filament\Member\Widgets\MyBusinessesOverview;
use App\Filament\Member\Widgets\UpcomingEventsAndResources;
use App\Services\LencoPaymentService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MemberPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('member')
            ->path('dashboard')
            ->brandName('LiVCCI Member Portal')
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('2.25rem')
            ->login()
            ->profile()
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'My Workspace',
                'Chamber Network',
                'Chamber Resources',
            ])
            ->renderHook(
                'panels::head.end',
                fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="' . asset('css/livcci-filament.css') . '">'),
            )
            ->renderHook(
                'panels::body.end',
                function (): HtmlString {
                    $scriptUrl = app(LencoPaymentService::class)->getWidgetScriptUrl();
                    $initiateUrl = route('payments.lenco.initiate');
                    $verifyUrl = route('payments.lenco.verify');
                    $csrf = csrf_token();

                    return new HtmlString(<<<HTML
<script src="{$scriptUrl}"></script>
<script>
window.livcciPayWithLenco = async function ({ profileId, invoiceId = null, amount = null, button = null }) {
    const origText = button ? button.innerText : '';
    if (button) {
        button.disabled = true;
        button.innerText = 'Starting Lenco...';
    }
    try {
        const res = await fetch('{$initiateUrl}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{$csrf}',
            },
            body: JSON.stringify({ profile_id: profileId, invoice_id: invoiceId, amount }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            alert(data.message || 'Unable to start Lenco payment.');
            return;
        }
        if (typeof window.LencoPay === 'undefined') {
            alert('Lenco checkout script could not be loaded. Check your internet connection.');
            return;
        }
        window.LencoPay.getPaid({
            key: data.key,
            reference: data.reference,
            email: data.email,
            amount: data.amount,
            currency: data.currency || 'ZMW',
            channels: data.channels || ['card', 'mobile-money'],
            customer: data.customer || {},
            onSuccess: async function (response) {
                if (button) button.innerText = 'Verifying payment...';
                const vRes = await fetch('{$verifyUrl}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{$csrf}',
                    },
                    body: JSON.stringify({ reference: response?.reference || data.reference }),
                });
                const vData = await vRes.json();
                alert(vData.message || (vData.ok ? 'Payment verified! Receipt generated.' : 'Verification pending.'));
                window.location.reload();
            },
            onClose: function () {
                if (button) {
                    button.disabled = false;
                    button.innerText = origText;
                }
            },
        });
    } catch (err) {
        alert('Payment error: ' + (err?.message || 'Unexpected error'));
    } finally {
        if (button) {
            button.disabled = false;
            button.innerText = origText;
        }
    }
};
</script>
HTML);
                },
            )
            ->colors([
                'primary' => Color::hex('#1876C3'),
                'info' => Color::hex('#1D2A68'),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Admin Portal')
                    ->url('/admin')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->visible(fn (): bool => (bool) auth()->user()?->is_admin),
            ])
            ->discoverResources(in: app_path('Filament/Member/Resources'), for: 'App\Filament\Member\Resources')
            ->discoverPages(in: app_path('Filament/Member/Pages'), for: 'App\Filament\Member\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Member/Widgets'), for: 'App\Filament\Member\Widgets')
            ->widgets([
                MemberStatsOverview::class,
                MyBusinessesOverview::class,
                UpcomingEventsAndResources::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
