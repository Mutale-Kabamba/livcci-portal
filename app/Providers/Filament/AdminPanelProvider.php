<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\PendingMembersTable;
use App\Filament\Widgets\PortalStatsOverview;
use App\Filament\Widgets\RecentInvoicesTable;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('LivCCI Admin')
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('2.25rem')
            ->profile()
            // Optional: staff turn it on from their profile page; the challenge runs on /login.
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->brandName('LiVCCI Admin')])
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                'panels::user-menu.before',
                fn (): string => auth()->user()?->can_switch_roles ? view('filament.shared.role-switcher')->render() : '',
            )
            ->renderHook(
                'panels::head.end',
                fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="' . asset('css/livcci-filament.css') . '?v=' . @filemtime(public_path('css/livcci-filament.css')) . '">'),
            )
            ->colors([
                'primary' => Color::hex('#1D2A68'),
                'info' => Color::hex('#1876C3'),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Member Portal')
                    ->url('/dashboard')
                    ->icon(Heroicon::OutlinedBuildingOffice2),
            ])
            ->plugin(\App\Filament\JobModule\JobModulePlugin::make()->navigationGroup('Opportunities'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                PortalStatsOverview::class,
                PendingMembersTable::class,
                \App\Filament\Widgets\MembershipArrearsTable::class,
                RecentInvoicesTable::class,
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
            ]);
    }
}
