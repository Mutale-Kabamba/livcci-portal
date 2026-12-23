<?php

namespace Tests\Feature;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Services\MembershipStandingService;
use App\Services\PaymentSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentSettlementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function applicant(): array
    {
        $tier = MembershipTier::create([
            'class' => MembershipTier::CLASS_CHAMBER, 'code' => 'chamber-a', 'name' => 'Category A',
            'annual_fee' => 1800, 'is_active' => true,
        ]);

        $profile = BusinessProfile::factory()->create([
            'membership_tier_id' => $tier->id,
            'membership_class' => MembershipTier::CLASS_CHAMBER,
            'standing' => BusinessProfile::STANDING_PENDING,
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'annual_fee' => 1800,
            'total_paid' => 0,
        ]);

        foreach (array_keys(BusinessProfile::REQUIRED_DOCUMENTS) as $type) {
            $profile->documents()->create([
                'document_type' => $type,
                'path' => "documents/{$type}.pdf",
            ]);
        }

        $invoice = Invoice::create([
            'profile_id' => $profile->id, 'amount' => 1800, 'status' => 'Unpaid',
            'invoice_number' => 'INV-TEST-001', 'due_date' => now()->addDays(30)->toDateString(),
        ]);
        MembershipSubscription::openFor($profile, (int) now()->year, $invoice, 1800);

        return [$profile, $invoice];
    }

    private function pay(BusinessProfile $profile, Invoice $invoice, float $amount): BusinessPayment
    {
        $payment = BusinessPayment::create([
            'profile_id' => $profile->id, 'invoice_id' => $invoice->id, 'amount' => $amount,
            'payment_method' => 'Bank Transfer', 'gateway' => 'manual', 'status' => 'pending_verification',
            'reference' => 'REF-'.uniqid(), 'payment_date' => now()->toDateString(),
        ]);

        return app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, null, 'Bank Transfer');
    }

    public function test_full_payment_gives_good_standing_and_calendar_year_expiry(): void
    {
        Carbon::setTestNow('2027-03-10 12:00');
        [$profile, $invoice] = $this->applicant();

        $this->pay($profile, $invoice, 1800);

        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertSame('approved', $profile->status);
        $this->assertTrue($profile->is_active);
        $this->assertSame('2027-12-31', $profile->subscription_expiry->toDateString(), 'Expiry is 31 Dec, not payment date + 1 year');
        $this->assertTrue($profile->subscriptions()->where('year', 2027)->first()->isPaidInFull());
        $this->assertSame('Paid', $invoice->fresh()->status);
    }

    public function test_half_payment_lists_member_but_not_in_good_standing(): void
    {
        Carbon::setTestNow('2027-03-10 12:00');
        [$profile, $invoice] = $this->applicant();

        $this->pay($profile, $invoice, 900);

        $profile->refresh();
        $this->assertTrue($profile->is_active, '50% activation threshold still lists the member');
        $this->assertSame('approved', $profile->status);
        $this->assertNotSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertNull($profile->subscription_expiry);
        $this->assertSame('Partially Paid', $invoice->fresh()->status);

        // The balance completes the year.
        $this->pay($profile->fresh(), $invoice, 900);
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->fresh()->standing);
    }

    public function test_partial_payment_by_a_suspended_member_keeps_them_suspended(): void
    {
        Carbon::setTestNow('2026-06-01');
        [$profile, $invoice] = $this->applicant();
        $this->pay($profile, $invoice, 1800); // 2026 paid

        app(MembershipStandingService::class)->run(Carbon::parse('2027-01-01'));
        app(MembershipStandingService::class)->run(Carbon::parse('2027-04-02'));
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->fresh()->standing);

        Carbon::setTestNow('2027-04-10');
        $renewal = Invoice::where('profile_id', $profile->id)->latest('id')->first();
        $this->pay($profile->fresh(), $renewal, 500);

        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->standing);
        $this->assertSame('suspended', $profile->status, 'Auto-approval must not override suspension');
        $this->assertFalse($profile->is_active);
    }
}
