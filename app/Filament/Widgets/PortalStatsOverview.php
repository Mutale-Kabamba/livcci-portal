<?php

namespace App\Filament\Widgets;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\Invoice;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortalStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalMembers = BusinessProfile::count();
        $approvedMembers = BusinessProfile::where('status', 'approved')->count();
        $pendingMembers = BusinessProfile::where('status', 'pending')->count();

        $totalCollected = (float) BusinessPayment::sum('amount');
        $unpaidAmount = (float) Invoice::where('status', 'Unpaid')->sum('amount');
        $unpaidCount = Invoice::where('status', 'Unpaid')->count();

        $upcomingEvents = ChamberEvent::query()
            ->where(function ($q) {
                $today = now()->toDateString();
                $q->where('event_date', '>=', $today)
                    ->orWhere('event_end_date', '>=', $today);
            })
            ->count();

        $totalEvents = ChamberEvent::count();
        $displayEventsCount = $upcomingEvents > 0 ? $upcomingEvents : $totalEvents;
        $eventsLabel = $upcomingEvents > 0 ? 'Scheduled activities' : 'Posted chamber events';

        return [
            Stat::make('Registered Members', number_format($totalMembers))
                ->description("{$approvedMembers} approved · {$pendingMembers} pending")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color($pendingMembers > 0 ? 'warning' : 'success'),

            Stat::make('Revenue Collected', 'ZMW ' . number_format($totalCollected, 2))
                ->description('Verified member payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Outstanding Invoices', 'ZMW ' . number_format($unpaidAmount, 2))
                ->description("{$unpaidCount} unpaid invoice" . ($unpaidCount === 1 ? '' : 's'))
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color($unpaidCount > 0 ? 'danger' : 'success'),

            Stat::make('Chamber Events', number_format($displayEventsCount))
                ->description($eventsLabel)
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
        ];
    }
}
