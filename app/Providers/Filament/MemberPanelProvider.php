<?php

namespace App\Providers\Filament;

use App\Filament\Member\Widgets\MemberStatsOverview;
use App\Filament\Member\Widgets\MyBusinessesOverview;
use App\Filament\Member\Widgets\UpcomingEventsAndResources;
use App\Services\LencoPaymentService;
use App\Http\Middleware\EnsureMemberEmailVerified;
use App\Http\Middleware\FilamentAuthenticate;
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
            ->brandName('LivCCI Member Portal')
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('2.25rem')
            ->profile()
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'My Workspace',
                'Opportunities',
                'Chamber Network',
                'Chamber Resources',
            ])
            ->renderHook(
                'panels::user-menu.before',
                fn (): string => auth()->user()?->can_switch_roles ? view('filament.shared.role-switcher')->render() : '',
            )
            ->renderHook(
                'panels::head.end',
                fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="' . asset('css/livcci-filament.css') . '?v=' . @filemtime(public_path('css/livcci-filament.css')) . '">'),
            )
            ->renderHook(
                'panels::content.start',
                fn (): string => view('filament.member.partials.email-verification-gate')->render(),
            )
            ->renderHook(
                'panels::body.end',
                fn (): string => view('filament.member.partials.make-payment-modal')->render(),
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
            ->plugin(\App\Filament\JobModule\JobModulePlugin::make()->navigationGroup('Opportunities'))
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
                \App\Http\Middleware\SecurityHeaders::class,
            ])
            ->authMiddleware([
                FilamentAuthenticate::class,
                EnsureMemberEmailVerified::class,
            ]);
    }
}
