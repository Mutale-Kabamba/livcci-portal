<?php

namespace App\Filament\Member\Widgets;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\Invoice;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MemberStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $userId = auth()->id();
        $profileIds = BusinessProfile::where('user_id', $userId)->pluck('id');

        $totalBusinesses = $profileIds->count();
        $approvedBusinesses = BusinessProfile::where('user_id', $userId)->where('status', 'approved')->count();
        $pendingBusinesses = BusinessProfile::where('user_id', $userId)->where('status', 'pending')->count();

        $outstandingDues = (float) Invoice::whereIn('profile_id', $profileIds)
            ->where('status', 'Unpaid')
            ->sum('amount');

        $unpaidCount = Invoice::whereIn('profile_id', $profileIds)
            ->where('status', 'Unpaid')
            ->count();

        $totalPaid = (float) BusinessPayment::whereIn('profile_id', $profileIds)->sum('amount');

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
            Stat::make('My Businesses', (string) $totalBusinesses)
                ->description("{$approvedBusinesses} approved · {$pendingBusinesses} pending")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color($approvedBusinesses > 0 ? 'success' : 'warning'),

            Stat::make('Outstanding Dues', 'ZMW ' . number_format($outstandingDues, 2))
                ->description($unpaidCount > 0 ? "{$unpaidCount} unpaid invoice" . ($unpaidCount === 1 ? '' : 's') : 'All dues settled')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color($unpaidCount > 0 ? 'warning' : 'success'),

            Stat::make('Total Paid', 'ZMW ' . number_format($totalPaid, 2))
                ->description('Verified payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Chamber Events', (string) $displayEventsCount)
                ->description($eventsLabel)
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
        ];
    }
}
