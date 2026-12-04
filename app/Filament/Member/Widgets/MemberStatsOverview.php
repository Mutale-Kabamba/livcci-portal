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

        $upcomingEvents = ChamberEvent::where('event_date', '>=', now()->toDateString())->count();

        return [
            Stat::make('My Businesses', (string) $totalBusinesses)
                ->description("{$approvedBusinesses} approved · {$pendingBusinesses} pending")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->chart([1, max(1, $totalBusinesses), max(1, $approvedBusinesses + $pendingBusinesses)])
                ->color($approvedBusinesses > 0 ? 'success' : 'warning'),

            Stat::make('Outstanding Dues', 'ZMW ' . number_format($outstandingDues, 2))
                ->description($unpaidCount > 0 ? "{$unpaidCount} unpaid invoice(s)" : 'All dues are settled')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->chart($unpaidCount > 0 ? [3, 4, 3, 5, 4] : [3, 2, 1, 0, 0])
                ->color($unpaidCount > 0 ? 'warning' : 'success'),

            Stat::make('Total Paid', 'ZMW ' . number_format($totalPaid, 2))
                ->description('Recorded membership payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart([1, 2, 3, 4, max(4, (int) ($totalPaid > 0 ? 6 : 2))])
                ->color('success'),

            Stat::make('Upcoming Events', (string) $upcomingEvents)
                ->description('Chamber meetings, workshops & expos')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->chart([2, 3, 2, 4, max(2, $upcomingEvents)])
                ->color('info'),
        ];
    }
}
