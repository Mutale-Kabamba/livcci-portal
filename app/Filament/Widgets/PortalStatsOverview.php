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

        $upcomingEvents = ChamberEvent::where('event_date', '>=', now()->toDateString())->count();

        return [
            Stat::make('Registered Members', number_format($totalMembers))
                ->description("{$approvedMembers} approved · {$pendingMembers} pending")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->chart([4, 6, 8, 10, max(12, $totalMembers)])
                ->color($pendingMembers > 0 ? 'warning' : 'success'),

            Stat::make('Revenue Collected', 'ZMW ' . number_format($totalCollected, 2))
                ->description('Total recorded member payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart([2, 4, 5, 7, 9])
                ->color('success'),

            Stat::make('Outstanding Invoices', 'ZMW ' . number_format($unpaidAmount, 2))
                ->description("{$unpaidCount} unpaid invoice(s)")
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->chart($unpaidCount > 0 ? [5, 4, 6, 5, $unpaidCount] : [2, 1, 0, 0, 0])
                ->color($unpaidCount > 0 ? 'danger' : 'success'),

            Stat::make('Upcoming Events', number_format($upcomingEvents))
                ->description('Scheduled chamber activities')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->chart([1, 2, 3, 2, max(2, $upcomingEvents)])
                ->color('info'),
        ];
    }
}
