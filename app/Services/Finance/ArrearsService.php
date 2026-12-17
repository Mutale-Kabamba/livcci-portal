<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\FinanceAuditLog;
use App\Models\MembershipSubscription;
use App\Models\User;
use App\Services\MembershipStandingService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The subscription arrears register (Constitution 16.2, 7.7.2): every member owing subscriptions,
 * by year, with how long it has been owed and what that means for their rights.
 */
class ArrearsService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    /**
     * @param  array{standing?: ?string, include_applicants?: bool, min?: ?float, search?: ?string}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function rows(array $filters = [], ?CarbonInterface $today = null): array
    {
        $today = Carbon::instance($today ?? now());

        $subscriptions = MembershipSubscription::query()
            ->with('businessProfile.membershipTier')
            ->where('year', '<=', $today->year)
            ->whereNull('paid_in_full_at')
            ->whereHas('businessProfile', function ($query) use ($filters) {
                $query->where('standing', '!=', BusinessProfile::STANDING_HONORARY)
                    ->when(empty($filters['include_applicants']), fn ($q) => $q->where('standing', '!=', BusinessProfile::STANDING_PENDING))
                    ->when($filters['standing'] ?? null, fn ($q, $s) => $q->where('standing', $s))
                    ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('company_name', 'like', "%{$s}%"));
            })
            ->orderBy('year')
            ->get()
            ->filter(fn (MembershipSubscription $s) => $s->outstanding > 0);

        $lastPaid = BusinessPayment::query()
            ->whereIn('profile_id', $subscriptions->pluck('business_profile_id')->unique())
            ->whereNotNull('verified_at')
            ->groupBy('profile_id')
            ->selectRaw('profile_id, MAX(verified_at) as last_paid')
            ->pluck('last_paid', 'profile_id');

        $rows = [];
        foreach ($subscriptions->groupBy('business_profile_id') as $profileId => $subs) {
            /** @var BusinessProfile $profile */
            $profile = $subs->first()->businessProfile;
            $oldest = $subs->first();
            $years = $subs->mapWithKeys(fn ($s) => [(int) $s->year => $s->outstanding])->all();
            $total = round(array_sum($years), 2);
            if (($filters['min'] ?? null) && $total < (float) $filters['min']) {
                continue;
            }

            $buckets = ['current' => 0.0, 'one_year' => 0.0, 'older' => 0.0];
            foreach ($years as $year => $amount) {
                $buckets[match (true) {
                    $year >= $today->year => 'current',
                    $year === $today->year - 1 => 'one_year',
                    default => 'older',
                }] += $amount;
            }

            $rows[] = [
                'profile' => $profile,
                'tier' => $profile->membershipTier?->name,
                'standing' => $profile->standing,
                'standing_label' => $profile->standing_label,
                'years' => $years,
                'total' => $total,
                'buckets' => array_map(fn ($v) => round($v, 2), $buckets),
                'oldest_year' => (int) $oldest->year,
                'days_overdue' => max(0, (int) $oldest->effectiveDueDate()->startOfDay()->diffInDays($today->copy()->startOfDay(), false)),
                'vote_lapsed' => $today->gt($oldest->votingLapsesAfter()),
                'suspends_after' => $oldest->suspendsAfter(),
                'payment_plan_until' => $profile->payment_plan_until,
                'reinstatement_deadline' => $profile->reinstatement_deadline,
                'last_paid' => isset($lastPaid[$profileId]) ? Carbon::parse($lastPaid[$profileId]) : null,
                'can_write_off' => $this->canWriteOff($profile, $today),
            ];
        }

        usort($rows, fn ($a, $b) => [$b['total'], $a['profile']->company_name] <=> [$a['total'], $b['profile']->company_name]);

        return $rows;
    }

    /** Totals for the register's header, with the ledger's membership receivables beside them. */
    public function summary(array $rows, ?CarbonInterface $today = null): array
    {
        $total = round(array_sum(array_column($rows, 'total')), 2);
        $ledger = $this->ledger->balance(Account::system('member_receivables'), $today ? Carbon::instance($today) : null);
        $byStanding = [];
        foreach ($rows as $row) {
            $byStanding[$row['standing_label']] ??= ['members' => 0, 'amount' => 0.0];
            $byStanding[$row['standing_label']]['members']++;
            $byStanding[$row['standing_label']]['amount'] = round($byStanding[$row['standing_label']]['amount'] + $row['total'], 2);
        }

        return [
            'members' => count($rows),
            'total' => $total,
            'buckets' => [
                'current' => round(array_sum(array_map(fn ($r) => $r['buckets']['current'], $rows)), 2),
                'one_year' => round(array_sum(array_map(fn ($r) => $r['buckets']['one_year'], $rows)), 2),
                'older' => round(array_sum(array_map(fn ($r) => $r['buckets']['older'], $rows)), 2),
            ],
            'by_standing' => $byStanding,
            'no_vote' => count(array_filter($rows, fn ($r) => $r['vote_lapsed'])),
            'on_plan' => count(array_filter($rows, fn ($r) => $r['payment_plan_until']?->endOfDay()->isFuture())),
            'ledger_receivables' => $ledger,
        ];
    }

    /** Years shown as columns: every year with arrears in the rows. */
    public function years(array $rows): array
    {
        $years = collect($rows)->flatMap(fn ($r) => array_keys($r['years']))->unique()->sort()->values()->all();

        return $years ?: [(int) now()->year];
    }

    /**
     * Only a terminated member whose 90-day reinstatement window has passed (7.7.2) can have arrears
     * written off: writing off earlier would clear the arrears and reinstate them.
     */
    public function canWriteOff(BusinessProfile $profile, ?CarbonInterface $today = null): bool
    {
        $today ??= now();

        return $profile->standing === BusinessProfile::STANDING_TERMINATED
            && $profile->reinstatement_deadline !== null
            && $profile->reinstatement_deadline->endOfDay()->lt($today);
    }

    /**
     * Write off a removed member's arrears as a bad debt, on a Board resolution.
     * Dr bad debts / Cr membership receivables (only what the books hold for the member).
     */
    public function writeOff(BusinessProfile $profile, string $resolution, CarbonInterface|string|null $on = null, ?User $by = null): float
    {
        $on = Carbon::parse($on ?? now());
        if (! $this->canWriteOff($profile, $on)) {
            throw ValidationException::withMessages(['profile' => 'Only a terminated member whose reinstatement window has passed can have arrears written off.']);
        }
        if (blank($resolution)) {
            throw ValidationException::withMessages(['resolution' => 'Give the Board resolution approving the write-off.']);
        }

        $open = $profile->subscriptions()->get()->filter(fn (MembershipSubscription $s) => $s->outstanding > 0);
        $total = round($open->sum(fn ($s) => $s->outstanding), 2);
        if ($total <= 0) {
            throw ValidationException::withMessages(['profile' => 'This member owes nothing.']);
        }

        return DB::transaction(function () use ($profile, $resolution, $on, $by, $open, $total) {
            $receivables = Account::system('member_receivables');
            $inBooks = min($total, max(0, $this->ledger->balance($receivables, null, null, $profile->id)));

            if ($inBooks >= 0.01) {
                $this->ledger->post([
                    'entry_date' => $on,
                    'description' => "Subscription arrears written off: {$profile->company_name}",
                    'reference' => $resolution,
                    'source' => $profile,
                    'source_event' => 'arrears_written_off:' . ($profile->subscriptions()->whereNotNull('written_off_at')->count() + 1) . ':' . $on->format('Ymd'),
                    'type' => 'auto',
                ], [
                    ['account_id' => Account::system('bad_debts')->id, 'cost_centre_id' => \App\Models\CostCentre::byCode('MEM')?->id, 'debit' => $inBooks],
                    ['account_id' => $receivables->id, 'business_profile_id' => $profile->id, 'credit' => $inBooks],
                ], $by);
            }

            foreach ($open as $subscription) {
                $subscription->update([
                    'amount_written_off' => round((float) $subscription->amount_written_off + $subscription->outstanding, 2),
                    'written_off_at' => $on,
                    'write_off_reference' => $resolution,
                ]);
            }
            FinanceAuditLog::record('arrears.written_off', "{$profile->company_name}: ZMW " . number_format($total, 2) . " written off (Board resolution {$resolution})", $profile);

            // Re-applies the standing rules; the member stays terminated as the window has passed.
            app(MembershipStandingService::class)->refresh($profile, $on);

            return $total;
        });
    }
}
