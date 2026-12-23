<?php

namespace App\Services;

use App\Mail\MembershipStandingNoticeMail;
use App\Models\BusinessProfile as Profile;
use App\Models\MembershipSubscription;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Applies the LivCCI Constitution's subscription and standing rules:
 *
 *  - 16.1 / 16.2.2  Financial year 1 Jan – 31 Dec; subscriptions payable by 1 January.
 *  - 16.2.1         Unpaid 30 days after the due date: right to vote lost.
 *  - 7.7.2          Unpaid on 31 March: suspended and notified; terminated one month after notice;
 *                   reinstatement within 90 days on payment of arrears (and reinstatement fee);
 *                   Board-approved payment plans of up to 12 months prevent suspension.
 *  - 7.1.3 / 9.1.2  Honorary members: life membership, never invoiced or suspended.
 */
class MembershipStandingService
{
    public function __construct(private InvoiceService $invoices)
    {
    }

    /**
     * Daily run: open the new subscription year where due, then re-evaluate every member.
     *
     * @return array{opened: array<int, string>, changes: array<int, array{profile: string, from: string, to: string}>}
     */
    public function run(?CarbonInterface $today = null, bool $dryRun = false): array
    {
        $today = Carbon::instance($today ?? now());
        $report = ['opened' => [], 'changes' => []];

        Profile::query()->with(['subscriptions', 'membershipTier'])->orderBy('id')->each(
            function (Profile $profile) use ($today, $dryRun, &$report) {
                if ($this->openYear($profile, $today->year, $dryRun)) {
                    $report['opened'][] = $profile->company_name;
                    if (! $dryRun) {
                        $profile->load('subscriptions');
                    }
                }

                $from = (string) $profile->standing;
                $to = $this->determine($profile, $today);

                if ($to !== $from) {
                    $report['changes'][] = ['profile' => $profile->company_name, 'from' => $from, 'to' => $to];
                }

                if (! $dryRun) {
                    $this->apply($profile, $to, $today);
                }
            }
        );

        return $report;
    }

    /**
     * Open (and invoice) a member's renewal for the given year. Returns true if one was (or would be) opened.
     */
    public function openYear(Profile $profile, int $year, bool $dryRun = false): bool
    {
        if ($profile->isHonorary()
            || in_array($profile->standing, [Profile::STANDING_PENDING, Profile::STANDING_TERMINATED], true)
            || $profile->status === 'pending') {
            return false;
        }

        $subscriptions = $profile->subscriptions;
        if ($subscriptions->isEmpty() || $subscriptions->contains('year', $year)) {
            return false; // not yet a member, or already open
        }

        if ($dryRun) {
            // Simulate the new year in memory so the report shows the transitions it causes.
            $previous = $subscriptions->firstWhere('year', $year - 1);
            $fee = (float) ($profile->membershipTier?->annual_fee ?? $profile->annual_fee ?? 0);
            $credit = $previous ? max(0, (float) $previous->amount_paid - (float) $previous->amount_due) : 0;
            $profile->setRelation('subscriptions', $subscriptions->concat([new MembershipSubscription([
                'year' => $year,
                'due_date' => Carbon::create($year, 1, 1)->toDateString(),
                'amount_due' => $fee,
                'amount_paid' => $credit,
                'paid_in_full_at' => $credit >= $fee ? now() : null,
            ])]));

            return true;
        }

        DB::transaction(function () use ($profile, $year, $subscriptions) {
            $fee = (float) ($profile->membershipTier?->annual_fee ?? $profile->annual_fee ?? 0);

            // Carry any overpayment from the previous year forward as credit.
            $previous = $subscriptions->firstWhere('year', $year - 1);
            $credit = 0.0;
            if ($previous && (float) $previous->amount_paid > (float) $previous->amount_due) {
                $credit = round((float) $previous->amount_paid - (float) $previous->amount_due, 2);
                $previous->update(['amount_paid' => $previous->amount_due]);
            }

            $applied = min($credit, $fee);
            $invoice = $fee - $applied > 0
                ? $this->invoices->issue($profile, $fee - $applied, Carbon::create($year, 1, 31))
                : null;

            MembershipSubscription::create([
                'business_profile_id' => $profile->id,
                'year' => $year,
                'due_date' => Carbon::create($year, 1, 1)->toDateString(),
                'amount_due' => $fee,
                'amount_paid' => $credit,
                'paid_in_full_at' => $credit >= $fee ? now() : null,
                'invoice_id' => $invoice?->id,
            ]);

            // Profile financial fields track the current billing year.
            $profile->forceFill([
                'annual_fee' => $fee,
                'total_paid' => $applied,
            ])->saveQuietly();
        });

        return true;
    }

    /**
     * Allocate a verified payment to the member's subscriptions, oldest arrears first.
     */
    public function applyPayment(Profile $profile, float $amount, ?CarbonInterface $paidAt = null): void
    {
        $paidAt ??= now();
        $remaining = round($amount, 2);

        if ($profile->subscriptions()->doesntExist()) {
            MembershipSubscription::openFor($profile, (int) $paidAt->year);
        }

        $open = $profile->subscriptions()->whereNull('paid_in_full_at')->orderBy('year')->get();

        foreach ($open as $subscription) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, $subscription->outstanding);
            $remaining = round($remaining - $take, 2);
            $this->credit($subscription, $take, $paidAt);
        }

        // Anything left over is held as credit on the latest year (carried forward on renewal).
        if ($remaining > 0) {
            $latest = $profile->subscriptions()->reorder('year', 'desc')->first();
            $this->credit($latest, $remaining, $paidAt);
        }

        $latestPaidYear = $profile->subscriptions()->whereNotNull('paid_in_full_at')->max('year');
        if ($latestPaidYear) {
            $profile->forceFill([
                'subscription_expiry' => Carbon::create((int) $latestPaidYear, 12, 31)->toDateString(),
            ])->saveQuietly();
        }

        $profile->unsetRelation('subscriptions');
    }

    /**
     * Work out the standing the constitution requires on the given day (no side effects).
     */
    public function determine(Profile $profile, ?CarbonInterface $today = null): string
    {
        $today = Carbon::instance($today ?? now());
        $current = (string) ($profile->standing ?: Profile::STANDING_PENDING);

        if ($profile->isHonorary()) {
            return Profile::STANDING_HONORARY;
        }

        $subscriptions = $profile->subscriptions->filter(fn ($s) => (int) $s->year <= $today->year);
        $outstanding = $subscriptions->reject(fn (MembershipSubscription $s) => $s->isPaidInFull())->sortBy('year');

        if ($current === Profile::STANDING_TERMINATED) {
            // Reinstatement (7.7.2): arrears cleared within the 90-day window OR within the same year cycle.
            $withinWindow = $profile->reinstatement_deadline === null
                || $profile->reinstatement_deadline->endOfDay()->gte($today);
            $sameYearCycle = $profile->terminated_at !== null
                && $profile->terminated_at->year === $today->year;

            return $outstanding->isEmpty() && $subscriptions->isNotEmpty() && ($withinWindow || $sameYearCycle)
                ? Profile::STANDING_GOOD
                : Profile::STANDING_TERMINATED;
        }

        if ($outstanding->isEmpty()) {
            return $subscriptions->isNotEmpty() ? Profile::STANDING_GOOD : $current;
        }

        // Applicants who have never paid are not yet members; the rules don't apply to them.
        if ($current === Profile::STANDING_PENDING && (float) $subscriptions->sum('amount_paid') <= 0) {
            return Profile::STANDING_PENDING;
        }

        $oldest = $outstanding->first();
        $votingLapsed = $today->gt($oldest->votingLapsesAfter());

        if ($profile->hasActivePaymentPlan($today)) {
            return $votingLapsed ? Profile::STANDING_VOTING_SUSPENDED : $this->keepGracePeriodStanding($current);
        }

        if ($current === Profile::STANDING_SUSPENDED && $profile->default_notice_at) {
            return $today->gt($profile->default_notice_at->copy()->addMonth()->endOfDay())
                ? Profile::STANDING_TERMINATED
                : Profile::STANDING_SUSPENDED;
        }

        if ($today->gt($oldest->suspendsAfter())) {
            return Profile::STANDING_SUSPENDED;
        }

        if ($votingLapsed) {
            return Profile::STANDING_VOTING_SUSPENDED;
        }

        return $this->keepGracePeriodStanding($current);
    }

    /**
     * Re-evaluate one member now and persist the result (used after payments and admin actions).
     */
    public function refresh(Profile $profile, ?CarbonInterface $today = null): Profile
    {
        $profile->load(['subscriptions', 'membershipTier']);
        $this->apply($profile, $this->determine($profile, $today), Carbon::instance($today ?? now()));

        return $profile->refresh();
    }

    /**
     * Manually reinstate a terminated member (e.g. after arrears are settled outside the same year cycle).
     */
    public function reinstate(Profile $profile, ?CarbonInterface $today = null): Profile
    {
        $today = Carbon::instance($today ?? now());
        $profile->load(['subscriptions', 'membershipTier']);

        $subscriptions = $profile->subscriptions->filter(fn ($s) => (int) $s->year <= $today->year);
        $outstanding = $subscriptions->reject(fn (MembershipSubscription $s) => $s->isPaidInFull());
        $to = $outstanding->isEmpty() && $subscriptions->isNotEmpty()
            ? Profile::STANDING_GOOD
            : Profile::STANDING_VOTING_SUSPENDED;

        $this->apply($profile, $to, $today);

        Log::info('Membership manually reinstated', ['profile_id' => $profile->id, 'to' => $to]);

        return $profile->refresh();
    }

    /** Members suspended or terminated for arrears, for Membership Committee review (7.7.2). */
    public static function arrearsQuery(): Builder
    {
        return Profile::query()->whereIn('standing', [Profile::STANDING_SUSPENDED, Profile::STANDING_TERMINATED]);
    }

    /** Terminated members whose reinstatement window has lapsed: the Board may remove them from the register. */
    public static function eligibleForRemovalQuery(): Builder
    {
        return Profile::query()
            ->where('standing', Profile::STANDING_TERMINATED)
            ->whereDate('reinstatement_deadline', '<', now()->toDateString());
    }

    private function keepGracePeriodStanding(string $current): string
    {
        // Within the grace period a member keeps their standing (good members stay good until the vote lapses).
        return in_array($current, [Profile::STANDING_GOOD, Profile::STANDING_PENDING, Profile::STANDING_VOTING_SUSPENDED], true)
            ? $current
            : Profile::STANDING_VOTING_SUSPENDED;
    }

    private function credit(MembershipSubscription $subscription, float $amount, CarbonInterface $paidAt): void
    {
        $paid = round((float) $subscription->amount_paid + $amount, 2);

        $subscription->update([
            'amount_paid' => $paid,
            'paid_in_full_at' => $subscription->paid_in_full_at
                ?? ($paid >= (float) $subscription->amount_due ? $paidAt : null),
        ]);
    }

    private function apply(Profile $profile, string $to, Carbon $today): void
    {
        $from = (string) $profile->standing;
        $updates = ['standing' => $to];

        switch ($to) {
            case Profile::STANDING_GOOD:
            case Profile::STANDING_HONORARY:
                $updates += [
                    'voting_suspended_at' => null,
                    'suspended_at' => null,
                    'default_notice_at' => null,
                    'terminated_at' => null,
                    'reinstatement_deadline' => null,
                ];
                // Lift a suspension/termination the standing rules imposed; listing itself is decided by syncListing().
                if (in_array($from, [Profile::STANDING_SUSPENDED, Profile::STANDING_TERMINATED], true)) {
                    $updates['status'] = 'pending';
                }
                break;

            case Profile::STANDING_VOTING_SUSPENDED:
                $updates['voting_suspended_at'] = $profile->voting_suspended_at ?? $today;
                // e.g. a payment plan approved while suspended lifts the suspension.
                if (in_array($from, [Profile::STANDING_SUSPENDED, Profile::STANDING_TERMINATED], true)) {
                    $updates += ['suspended_at' => null, 'default_notice_at' => null, 'terminated_at' => null, 'reinstatement_deadline' => null, 'status' => 'pending'];
                }
                break;

            case Profile::STANDING_SUSPENDED:
                $updates += [
                    'voting_suspended_at' => $profile->voting_suspended_at ?? $today,
                    'suspended_at' => $profile->suspended_at ?? $today,
                    'default_notice_at' => $profile->default_notice_at ?? $today,
                    'status' => 'suspended',
                    'is_active' => false,
                ];
                break;

            case Profile::STANDING_TERMINATED:
                $updates += [
                    'terminated_at' => $profile->terminated_at ?? $today,
                    'reinstatement_deadline' => $profile->reinstatement_deadline ?? $today->copy()->addDays(90)->toDateString(),
                    'status' => 'deactivated',
                    'is_active' => false,
                ];
                break;
        }

        $profile->forceFill($updates);
        $changed = $profile->isDirty();
        if ($changed) {
            $profile->saveQuietly();
        }

        // Two-level approval: listed only with details AND payment approved, and not suspended/terminated.
        $profile->syncListing();

        if (! $changed) {
            return;
        }

        if ($from === $to) {
            return;
        }

        if ($to === Profile::STANDING_TERMINATED) {
            $this->addReinstatementFee($profile);
        }

        if (in_array($to, [Profile::STANDING_SUSPENDED, Profile::STANDING_TERMINATED], true)) {
            $this->notify($profile, $to);
        }

        Log::info('Membership standing changed', ['profile_id' => $profile->id, 'from' => $from, 'to' => $to]);
    }

    private function addReinstatementFee(Profile $profile): void
    {
        $fee = (float) Setting::get('membership.reinstatement_fee', 0);
        if ($fee <= 0) {
            return;
        }

        $latest = $profile->subscriptions()->reorder('year', 'desc')->first();
        $latest?->update(['amount_due' => (float) $latest->amount_due + $fee, 'paid_in_full_at' => null]);
        $profile->unsetRelation('subscriptions');
    }

    private function notify(Profile $profile, string $standing): void
    {
        if (blank($profile->contact_email)) {
            return;
        }

        $outstanding = (float) $profile->subscriptions()->get()->sum(fn (MembershipSubscription $s) => $s->outstanding);

        try {
            Mail::to($profile->contact_email)->send(new MembershipStandingNoticeMail(
                $profile,
                $standing === Profile::STANDING_TERMINATED ? MembershipStandingNoticeMail::TERMINATED : MembershipStandingNoticeMail::SUSPENDED,
                $outstanding,
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to send membership standing notice', ['profile_id' => $profile->id, 'error' => $e->getMessage()]);
        }
    }
}
