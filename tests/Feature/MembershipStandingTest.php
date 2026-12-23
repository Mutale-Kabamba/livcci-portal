<?php

namespace Tests\Feature;

use App\Mail\MembershipStandingNoticeMail;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Services\MembershipStandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Constitution 16.2 and 7.7.2: subscription calendar, vote loss, suspension, termination, reinstatement.
 */
class MembershipStandingTest extends TestCase
{
    use RefreshDatabase;

    private MembershipTier $tier;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        $this->tier = MembershipTier::create([
            'class' => MembershipTier::CLASS_CHAMBER,
            'code' => 'chamber-a',
            'name' => 'Category A',
            'employee_band' => 'Up to 10 employees',
            'annual_fee' => 1800,
            'has_voting_rights' => true,
            'board_eligible' => true,
            'is_active' => true,
        ]);

        MembershipTier::create([
            'class' => MembershipTier::CLASS_HONORARY,
            'code' => 'honorary',
            'name' => 'Honorary',
            'annual_fee' => 0,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function service(): MembershipStandingService
    {
        return app(MembershipStandingService::class);
    }

    /** A member in good standing with the given fully paid years. */
    private function member(array $paidYears = [2026], array $attributes = []): BusinessProfile
    {
        $profile = BusinessProfile::factory()->approved()->create(array_merge([
            'membership_tier_id' => $this->tier->id,
            'membership_class' => MembershipTier::CLASS_CHAMBER,
            'standing' => BusinessProfile::STANDING_GOOD,
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'annual_fee' => 1800,
            'total_paid' => 1800,
            'is_active' => true,
        ], $attributes));

        foreach (array_keys(BusinessProfile::REQUIRED_DOCUMENTS) as $type) {
            $profile->documents()->create([
                'document_type' => $type,
                'path' => "documents/{$type}.pdf",
            ]);
        }

        foreach ($paidYears as $year) {
            MembershipSubscription::create([
                'business_profile_id' => $profile->id,
                'year' => $year,
                'due_date' => "{$year}-01-01",
                'amount_due' => 1800,
                'amount_paid' => 1800,
                'paid_in_full_at' => "{$year}-01-10",
            ]);
        }

        return $profile;
    }

    private function runOn(string $date): void
    {
        Carbon::setTestNow(Carbon::parse($date)->setTime(6, 0));
        $this->service()->run();
    }

    public function test_full_unpaid_lifecycle_follows_the_constitution(): void
    {
        $profile = $this->member();

        // 1 Jan: renewal opened and invoiced (16.2.2), member still in good standing.
        $this->runOn('2027-01-01');
        $subscription = $profile->subscriptions()->where('year', 2027)->first();
        $this->assertNotNull($subscription);
        $this->assertSame('2027-01-01', $subscription->due_date->toDateString());
        $this->assertEquals(1800, (float) $subscription->amount_due);
        $this->assertNotNull($subscription->invoice_id);
        $this->assertSame('2027-01-31', Invoice::find($subscription->invoice_id)->due_date->toDateString());
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->fresh()->standing);

        // Running again the same day is idempotent.
        $this->runOn('2027-01-01');
        $this->assertSame(1, $profile->subscriptions()->where('year', 2027)->count());

        // Day 30: still good.
        $this->runOn('2027-01-31');
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->fresh()->standing);

        // After 30 days: vote lost (16.2.1).
        $this->runOn('2027-02-01');
        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->standing);
        $this->assertTrue($profile->is_active, 'Directory listing is kept until suspension');
        $this->assertFalse($profile->canVote());

        // 31 Mar: not yet suspended.
        $this->runOn('2027-03-31');
        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->fresh()->standing);

        // Unpaid on 31 March: suspended and notified (7.7.2).
        $this->runOn('2027-04-01');
        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->standing);
        $this->assertSame('suspended', $profile->status);
        $this->assertFalse($profile->is_active);
        $this->assertSame('2027-04-01', $profile->default_notice_at->toDateString());
        Mail::assertSent(MembershipStandingNoticeMail::class, 1);

        // One month after notice: still suspended on the last day...
        $this->runOn('2027-05-01');
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->fresh()->standing);

        // ...then terminated ipso facto, with a 90-day reinstatement window.
        $this->runOn('2027-05-02');
        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_TERMINATED, $profile->standing);
        $this->assertSame('deactivated', $profile->status);
        $this->assertSame('2027-07-31', $profile->reinstatement_deadline->toDateString());
        Mail::assertSent(MembershipStandingNoticeMail::class, 2);
        $this->assertTrue(MembershipStandingService::arrearsQuery()->whereKey($profile->id)->exists());

        // Terminated members are not re-invoiced the following year.
        $this->runOn('2028-01-01');
        $this->assertFalse($profile->subscriptions()->where('year', 2028)->exists());
    }

    public function test_paying_arrears_within_ninety_days_reinstates(): void
    {
        $profile = $this->member();
        foreach (['2027-01-01', '2027-04-01', '2027-05-02'] as $day) {
            $this->runOn($day);
        }
        $this->assertSame(BusinessProfile::STANDING_TERMINATED, $profile->fresh()->standing);

        Carbon::setTestNow('2027-06-15 10:00');
        $this->service()->applyPayment($profile->fresh(), 1800);
        $profile = $this->service()->refresh($profile->fresh());

        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertSame('approved', $profile->status);
        $this->assertTrue($profile->is_active);
        $this->assertNull($profile->terminated_at);
        $this->assertSame('2027-12-31', $profile->subscription_expiry->toDateString());
    }

    public function test_paying_in_the_same_year_cycle_reinstates_even_after_ninety_days(): void
    {
        $profile = $this->member();
        foreach (['2027-01-01', '2027-04-01', '2027-05-02'] as $day) {
            $this->runOn($day);
        }

        Carbon::setTestNow('2027-08-15 10:00');
        $this->service()->applyPayment($profile->fresh(), 1800);
        $profile = $this->service()->refresh($profile->fresh());

        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertSame('approved', $profile->status);
        $this->assertTrue($profile->is_active);
        $this->assertNull($profile->terminated_at);
    }

    public function test_paying_in_a_new_year_cycle_does_not_auto_reinstate_but_manual_reinstate_works(): void
    {
        $profile = $this->member();
        foreach (['2027-01-01', '2027-04-01', '2027-05-02'] as $day) {
            $this->runOn($day);
        }

        Carbon::setTestNow('2028-01-15 10:00');
        $this->service()->applyPayment($profile->fresh(), 1800);
        $profile = $this->service()->refresh($profile->fresh());

        $this->assertSame(BusinessProfile::STANDING_TERMINATED, $profile->standing);
        $this->assertTrue(MembershipStandingService::eligibleForRemovalQuery()->whereKey($profile->id)->exists());

        $profile = $this->service()->reinstate($profile);
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertSame('approved', $profile->status);
        $this->assertTrue($profile->is_active);
        $this->assertNull($profile->terminated_at);
    }

    public function test_partial_payment_does_not_restore_good_standing(): void
    {
        $profile = $this->member();
        $this->runOn('2027-01-01');
        $this->runOn('2027-02-15');

        $this->service()->applyPayment($profile->fresh(), 900);
        $profile = $this->service()->refresh($profile->fresh());

        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->standing);
        $this->assertSame('2026-12-31', $profile->subscription_expiry->toDateString());
    }

    public function test_payment_on_time_keeps_good_standing(): void
    {
        $profile = $this->member();
        $this->runOn('2027-01-01');

        Carbon::setTestNow('2027-01-20');
        $this->service()->applyPayment($profile->fresh(), 1800);

        $this->runOn('2027-06-01');
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->fresh()->standing);
    }

    public function test_approved_payment_plan_prevents_suspension(): void
    {
        $profile = $this->member();
        $this->runOn('2027-01-01');
        $this->runOn('2027-02-15');

        $profile->refresh()->forceFill(['payment_plan_until' => '2027-12-31'])->save();

        $this->runOn('2027-06-01');
        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->standing, 'Vote still lost (16.2.1)');
        $this->assertNull($profile->suspended_at);
        $this->assertTrue($profile->is_active);
        Mail::assertNotSent(MembershipStandingNoticeMail::class);

        // Once the plan lapses unpaid, suspension applies.
        $this->runOn('2028-01-02');
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->fresh()->standing);
    }

    public function test_payment_plan_approved_while_suspended_lifts_suspension(): void
    {
        $profile = $this->member();
        $this->runOn('2027-01-01');
        $this->runOn('2027-04-02');
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->fresh()->standing);

        $profile->refresh()->forceFill(['payment_plan_until' => '2027-12-31'])->save();
        $profile = $this->service()->refresh($profile);

        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->standing);
        $this->assertSame('approved', $profile->status);
        $this->assertNull($profile->suspended_at);
    }

    public function test_honorary_members_are_never_invoiced_or_suspended(): void
    {
        $profile = $this->member([2026], [
            'membership_class' => MembershipTier::CLASS_HONORARY,
            'standing' => BusinessProfile::STANDING_HONORARY,
        ]);

        $this->runOn('2027-01-01');
        $this->runOn('2027-06-01');

        $profile->refresh();
        $this->assertFalse($profile->subscriptions()->where('year', 2027)->exists());
        $this->assertSame(BusinessProfile::STANDING_HONORARY, $profile->standing);
        $this->assertTrue($profile->is_active);
        $this->assertFalse($profile->canVote(), '9.1.2: honorary members have no vote');
        $this->assertFalse($profile->canContestBoard());
    }

    public function test_unpaid_applicants_stay_pending(): void
    {
        $profile = BusinessProfile::factory()->create([
            'membership_tier_id' => $this->tier->id,
            'standing' => BusinessProfile::STANDING_PENDING,
            'annual_fee' => 1800,
        ]);
        Carbon::setTestNow('2026-12-01');
        MembershipSubscription::openFor($profile, 2026, null, 1800);

        $this->runOn('2027-06-01');

        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_PENDING, $profile->standing);
        $this->assertFalse($profile->subscriptions()->where('year', 2027)->exists());
        Mail::assertNotSent(MembershipStandingNoticeMail::class);
    }

    public function test_first_year_joiners_get_ninety_days_before_suspension(): void
    {
        Carbon::setTestNow('2027-06-01');
        $profile = $this->member([], ['standing' => BusinessProfile::STANDING_GOOD]);
        MembershipSubscription::create([
            'business_profile_id' => $profile->id,
            'year' => 2027,
            'due_date' => '2027-06-01',
            'amount_due' => 1800,
            'amount_paid' => 900,
        ]);

        $this->runOn('2027-07-15');
        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->fresh()->standing);

        $this->runOn('2027-08-30');
        $this->assertSame(BusinessProfile::STANDING_VOTING_SUSPENDED, $profile->fresh()->standing);

        $this->runOn('2027-08-31');
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->fresh()->standing);
    }

    public function test_payments_settle_oldest_arrears_first_and_carry_credit(): void
    {
        $profile = $this->member([2026]);
        MembershipSubscription::create(['business_profile_id' => $profile->id, 'year' => 2027, 'due_date' => '2027-01-01', 'amount_due' => 1800, 'amount_paid' => 0]);
        MembershipSubscription::create(['business_profile_id' => $profile->id, 'year' => 2028, 'due_date' => '2028-01-01', 'amount_due' => 1800, 'amount_paid' => 0]);

        Carbon::setTestNow('2028-02-01');
        $this->service()->applyPayment($profile, 2500);

        $years = $profile->subscriptions()->get()->keyBy('year');
        $this->assertTrue($years[2027]->isPaidInFull());
        $this->assertEquals(700, (float) $years[2028]->amount_paid);
        $this->assertFalse($years[2028]->isPaidInFull());
        $this->assertSame('2027-12-31', $profile->fresh()->subscription_expiry->toDateString());

        // Overpayment is kept as credit and carried into the next renewal.
        $this->service()->applyPayment($profile->fresh(), 2000);
        $this->assertEquals(2700, (float) $profile->subscriptions()->where('year', 2028)->value('amount_paid'));

        $this->runOn('2029-01-01');
        $renewal = $profile->subscriptions()->where('year', 2029)->first();
        $this->assertEquals(900, (float) $renewal->amount_paid);
        $this->assertEquals(1800, (float) $profile->subscriptions()->where('year', 2028)->value('amount_paid'));
        $this->assertEquals(900, (float) Invoice::find($renewal->invoice_id)->amount);
    }

    public function test_voting_and_board_eligibility_depend_on_consecutive_paid_years(): void
    {
        Carbon::setTestNow('2026-12-11');

        $this->assertFalse($this->member([2026])->canVote());

        $twoYears = $this->member([2025, 2026]);
        $this->assertTrue($twoYears->canVote(), '9.1: two years fully paid');
        $this->assertFalse($twoYears->canContestBoard(), '10.1.4: three years needed');

        $threeYears = $this->member([2024, 2025, 2026]);
        $this->assertTrue($threeYears->canContestBoard());

        $gap = $this->member([2023, 2024, 2026]);
        $this->assertFalse($gap->canVote(), 'Years must be consecutive');

        $suspended = $this->member([2024, 2025, 2026], ['standing' => BusinessProfile::STANDING_VOTING_SUSPENDED]);
        $this->assertFalse($suspended->canVote());
        $this->assertFalse($suspended->canContestBoard());

        $associate = $this->member([2024, 2025, 2026], ['membership_class' => MembershipTier::CLASS_ASSOCIATE]);
        $this->assertFalse($associate->canContestBoard(), '10.1.4(d)');
    }
}
