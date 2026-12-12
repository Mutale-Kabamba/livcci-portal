<?php

namespace App\Filament\Member\Widgets;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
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

        $ownedProfiles = BusinessProfile::where('user_id', $userId)->get();
        $outstandingDues = (float) $ownedProfiles->sum(fn (BusinessProfile $p) => $p->balance);
        $nextDue = $ownedProfiles->map(fn (BusinessProfile $p) => $p->balance_due_date)->filter()->sort()->first();


        $totalPaid = (float) BusinessPayment::whereIn('profile_id', $profileIds)->where('status', 'verified')->sum('amount');
        $awaitingApproval = BusinessPayment::whereIn('profile_id', $profileIds)->where('status', 'pending_verification')->count();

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

        $profiles = BusinessProfile::where('user_id', $userId)->with('subscriptions')->get();
        $standingStat = $this->standingStat($profiles);

        return [
            $standingStat,

            Stat::make('My Businesses', (string) $totalBusinesses)
                ->description("{$approvedBusinesses} approved · {$pendingBusinesses} pending")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color($approvedBusinesses > 0 ? 'success' : 'warning'),

            Stat::make('Balance Due', 'ZMW ' . number_format($outstandingDues, 2))
                ->description($outstandingDues > 0
                    ? ($nextDue ? 'Due by ' . $nextDue->format('j M Y') . ($nextDue->isPast() ? ' (overdue)' : '') : 'Balance outstanding')
                    : 'All dues settled')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color($outstandingDues > 0 ? (($nextDue?->isPast()) ? 'danger' : 'warning') : 'success'),

            Stat::make('Total Paid', 'ZMW ' . number_format($totalPaid, 2))
                ->description($awaitingApproval > 0 ? "Approved payments · {$awaitingApproval} awaiting approval" : 'Approved payments')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Chamber Events', (string) $displayEventsCount)
                ->description($eventsLabel)
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
        ];
    }

    /**
     * Constitution 7.4 / 9.1 / 10.1.4: show each business's standing and election eligibility.
     */
    private function standingStat($profiles): Stat
    {
        if ($profiles->isEmpty()) {
            return Stat::make('Membership Standing', 'No business yet')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color('gray');
        }

        $primary = $profiles->sortBy(fn (BusinessProfile $p) => $p->verification_status === BusinessProfile::VERIFICATION_CHANGES ? -1 : match ($p->standing) {
            BusinessProfile::STANDING_TERMINATED => 0,
            BusinessProfile::STANDING_SUSPENDED => 1,
            BusinessProfile::STANDING_VOTING_SUSPENDED => 2,
            BusinessProfile::STANDING_PENDING => 3,
            default => 4,
        })->first();

        if (! $primary->isListed() && $primary->standing !== BusinessProfile::STANDING_HONORARY) {
            $blockers = $primary->listingBlockers();

            return Stat::make('Membership Status', $profiles->count() > 1 ? $primary->company_name . ': Not listed yet' : 'Not listed yet')
                ->description($blockers[0] ?? 'Awaiting approval')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($primary->verification_status === BusinessProfile::VERIFICATION_CHANGES ? 'danger' : 'warning');
        }

        $eligibility = $primary->canContestBoard()
            ? 'Can vote and stand for the Board'
            : ($primary->canVote()
                ? 'Can vote · Board needs 3 paid years'
                : match ($primary->standing) {
                    BusinessProfile::STANDING_HONORARY => 'Honorary: no subscription, no vote',
                    BusinessProfile::STANDING_PENDING => 'Activates once your first payment is verified',
                    BusinessProfile::STANDING_VOTING_SUSPENDED => 'Pay your subscription to restore voting rights',
                    BusinessProfile::STANDING_SUSPENDED => 'Suspended: settle arrears to avoid termination',
                    BusinessProfile::STANDING_TERMINATED => 'Terminated: pay arrears before '
                        .($primary->reinstatement_deadline?->format('j M Y') ?? 'the deadline').' to reinstate',
                    default => 'Voting needs 2 consecutive paid years',
                });

        $label = $profiles->count() > 1 ? $primary->company_name.': '.$primary->standing_label : $primary->standing_label;

        return Stat::make('Membership Standing', $label)
            ->description($eligibility)
            ->descriptionIcon(Heroicon::OutlinedShieldCheck)
            ->color(match ($primary->standing) {
                BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY => 'success',
                BusinessProfile::STANDING_SUSPENDED, BusinessProfile::STANDING_TERMINATED => 'danger',
                default => 'warning',
            });
    }
}
