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
        $pendingMembers = $totalMembers - $approvedMembers;

        $totalCollected = (float) BusinessPayment::where('status', 'verified')->sum('amount');
        // What members still owe this year: annual fee minus approved payments.
        $owing = BusinessProfile::query()->get(['id', 'annual_fee', 'total_paid', 'registration_fee', 'registration_fee_paid', 'standing'])->filter(fn (BusinessProfile $p): bool => $p->balance > 0);
        $unpaidAmount = (float) $owing->sum(fn (BusinessProfile $p): float => $p->balance);
        $unpaidCount = $owing->count();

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
                ->description("{$approvedMembers} listed · {$pendingMembers} not listed")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color($pendingMembers > 0 ? 'warning' : 'success'),

            Stat::make('Revenue Collected', 'ZMW ' . number_format($totalCollected, 2))
                ->description('Approved member payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Outstanding Balances', 'ZMW ' . number_format($unpaidAmount, 2))
                ->description("{$unpaidCount} business" . ($unpaidCount === 1 ? '' : 'es') . ' with a balance')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color($unpaidCount > 0 ? 'danger' : 'success'),

            Stat::make('Chamber Events', number_format($displayEventsCount))
                ->description($eventsLabel)
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
        ];
    }
}
