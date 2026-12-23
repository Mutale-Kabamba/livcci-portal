<?php

namespace Tests\Feature;

use App\Mail\BusinessVerificationMail;
use App\Mail\PaymentRejectedMail;
use App\Mail\WelcomeApprovedMember;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\BusinessVerificationService;
use App\Services\MembershipStandingService;
use App\Services\PaymentSettlementService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Two-level approval: (1) business details & documents, (2) payment. Listed only when both are approved.
 */
class BusinessApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        Carbon::setTestNow('2027-03-10 10:00');

        $this->admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A freshly registered business: details under review, unpaid invoice, open subscription. */
    private function applicant(float $fee = 1800, bool $withDocuments = true): array
    {
        $tier = MembershipTier::firstOrCreate(['code' => 'chamber-a'], [
            'class' => 'chamber', 'name' => 'Category A', 'annual_fee' => $fee, 'is_active' => true,
        ]);
        $profile = BusinessProfile::factory()->create([
            'membership_tier_id' => $tier->id,
            'standing' => BusinessProfile::STANDING_PENDING,
            'annual_fee' => $fee,
            'total_paid' => 0,
            'status' => 'pending',
        ]);
        if ($withDocuments) {
            foreach (array_keys(BusinessProfile::REQUIRED_DOCUMENTS) as $type) {
                $profile->documents()->create([
                    'document_type' => $type,
                    'path' => "documents/{$type}.pdf",
                ]);
            }
        }
        $invoice = Invoice::create([
            'profile_id' => $profile->id, 'amount' => $fee, 'status' => 'Unpaid',
            'invoice_number' => 'INV-' . $profile->id, 'due_date' => '2027-04-09',
        ]);
        MembershipSubscription::openFor($profile, 2027, $invoice, $fee);

        return [$profile, $invoice];
    }

    private function onlinePayment(BusinessProfile $profile, Invoice $invoice, float $amount): BusinessPayment
    {
        $payment = app(PaymentSettlementService::class)->initiateLencoPayment($profile, $invoice, $amount);

        return app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, null, 'card');
    }

    private function bankDeposit(BusinessProfile $profile, Invoice $invoice, float $amount): BusinessPayment
    {
        return app(PaymentSettlementService::class)->submitManualPayment(
            $profile, $invoice, $amount, 'Bank Transfer', 'DEP-123', now()->toDateString(), 'proof-of-payments/pop.pdf',
        );
    }

    public function test_new_registration_starts_under_review_and_unlisted(): void
    {
        [$profile] = $this->applicant();

        $this->assertSame(BusinessProfile::VERIFICATION_PENDING, $profile->fresh()->verification_status);
        $this->assertFalse($profile->fresh()->isListed());
        $this->assertSame(BusinessProfile::PAYMENT_UNPAID, $profile->fresh()->paymentApprovalState());
    }

    public function test_admin_cannot_approve_or_list_when_required_documents_are_missing(): void
    {
        [$profile, $invoice] = $this->applicant(1800, withDocuments: false);

        // Even with full payment, cannot approve details while required documents are missing.
        $this->onlinePayment($profile, $invoice, 1800);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(BusinessVerificationService::class)->approve($profile->fresh(), $this->admin);
    }

    public function test_business_cannot_be_listed_without_all_required_documents_even_if_approved_and_paid(): void
    {
        [$profile, $invoice] = $this->applicant(1800, withDocuments: false);
        $profile->forceFill([
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
        ])->save();

        // Missing all 4 required documents.
        $this->onlinePayment($profile->fresh(), $invoice, 1800);
        $profile->refresh();
        $this->assertFalse($profile->hasAllRequiredDocuments());
        $this->assertFalse($profile->isListed());
        $this->assertFalse($profile->is_active);
        $this->assertSame('pending', $profile->status);

        // Adding only 3 of the 4 still blocks listing.
        foreach (array_slice(array_keys(BusinessProfile::REQUIRED_DOCUMENTS), 0, 3) as $type) {
            $profile->documents()->create(['document_type' => $type, 'path' => "documents/{$type}.pdf"]);
        }
        $profile->refresh()->syncListing();
        $this->assertFalse($profile->fresh()->isListed());

        // Adding the 4th required document allows listing.
        $last = array_slice(array_keys(BusinessProfile::REQUIRED_DOCUMENTS), 3, 1)[0];
        $profile->documents()->create(['document_type' => $last, 'path' => "documents/{$last}.pdf"]);
        $profile->refresh()->syncListing();
        $this->assertTrue($profile->fresh()->isListed());
    }

    public function test_online_payment_is_auto_approved_but_does_not_list_without_details_approval(): void
    {
        [$profile, $invoice] = $this->applicant();

        $payment = $this->onlinePayment($profile, $invoice, 1800);

        $this->assertSame('verified', $payment->status, 'Gateway-verified payments are approved automatically');
        $profile->refresh();
        $this->assertSame(BusinessProfile::PAYMENT_PAID, $profile->paymentApprovalState());
        $this->assertFalse($profile->is_active);
        $this->assertSame('pending', $profile->status);
        $this->assertContains('Business details are being reviewed', $profile->listingBlockers());
        Mail::assertNotSent(WelcomeApprovedMember::class);
    }

    public function test_details_approval_alone_does_not_list(): void
    {
        [$profile] = $this->applicant();

        app(BusinessVerificationService::class)->approve($profile, $this->admin);

        $profile->refresh();
        $this->assertTrue($profile->isEntityApproved());
        $this->assertFalse($profile->is_active);
        $this->assertSame('pending', $profile->status);
        Mail::assertSent(BusinessVerificationMail::class, fn ($m) => $m->kind === BusinessVerificationMail::APPROVED);
        Mail::assertNotSent(WelcomeApprovedMember::class);
    }

    public function test_listed_once_both_approvals_are_in_place_in_either_order(): void
    {
        // Details first, then payment.
        [$a, $invoiceA] = $this->applicant();
        app(BusinessVerificationService::class)->approve($a, $this->admin);
        $this->onlinePayment($a->fresh(), $invoiceA, 1800);
        $this->assertTrue($a->fresh()->is_active);
        $this->assertSame('approved', $a->fresh()->status);

        // Payment first, then details.
        [$b, $invoiceB] = $this->applicant();
        $this->onlinePayment($b, $invoiceB, 1800);
        $this->assertFalse($b->fresh()->is_active);
        app(BusinessVerificationService::class)->approve($b->fresh(), $this->admin);
        $this->assertTrue($b->fresh()->is_active);
        $this->assertSame('approved', $b->fresh()->status);

        Mail::assertSent(WelcomeApprovedMember::class, 2);
    }

    public function test_bank_deposit_waits_for_admin_payment_approval(): void
    {
        [$profile, $invoice] = $this->applicant();
        app(BusinessVerificationService::class)->approve($profile, $this->admin);

        $payment = $this->bankDeposit($profile->fresh(), $invoice, 1800);

        $profile->refresh();
        $this->assertSame('pending_verification', $payment->status);
        $this->assertSame(BusinessProfile::PAYMENT_AWAITING, $profile->paymentApprovalState());
        $this->assertEquals(0, (float) $profile->total_paid, 'Unapproved proof of payment does not count');
        $this->assertFalse($profile->is_active);
        $this->assertContains('Your proof of payment is awaiting approval', $profile->listingBlockers());
        $this->assertSame('Pending Verification', $invoice->fresh()->status);

        app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, $this->admin->id);

        $profile->refresh();
        $this->assertSame(BusinessProfile::PAYMENT_PAID, $profile->paymentApprovalState());
        $this->assertTrue($profile->is_active);
        $this->assertSame('Paid', $invoice->fresh()->status);
    }

    public function test_rejected_deposit_emails_the_reason_and_does_not_count(): void
    {
        [$profile, $invoice] = $this->applicant();
        $payment = $this->bankDeposit($profile, $invoice, 1800);

        app(PaymentSettlementService::class)->rejectPayment($payment, 'Deposit slip is unreadable.', $this->admin->id);

        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertSame('Unpaid', $invoice->fresh()->status);
        $this->assertEquals(0, (float) $profile->fresh()->total_paid);
        Mail::assertSent(PaymentRejectedMail::class, fn ($m) => $m->payment->rejection_reason === 'Deposit slip is unreadable.');
    }

    public function test_fifty_percent_threshold_for_payment_approval(): void
    {
        [$profile, $invoice] = $this->applicant(1000);
        app(BusinessVerificationService::class)->approve($profile, $this->admin);

        $this->onlinePayment($profile->fresh(), $invoice, 490);
        $this->assertFalse($profile->fresh()->is_active, '49% is not enough');
        $this->assertSame(BusinessProfile::PAYMENT_PARTIAL, $profile->fresh()->paymentApprovalState());

        $this->onlinePayment($profile->fresh(), $invoice, 10);
        $this->assertTrue($profile->fresh()->is_active, '50% lists the business');
        $this->assertEquals(500, $profile->fresh()->balance);
    }

    public function test_request_changes_unlists_and_member_can_resubmit(): void
    {
        [$profile, $invoice] = $this->applicant();
        app(BusinessVerificationService::class)->approve($profile, $this->admin);
        $this->onlinePayment($profile->fresh(), $invoice, 1800);
        $this->assertTrue($profile->fresh()->is_active);

        app(BusinessVerificationService::class)->requestChanges($profile->fresh(), ['documents', 'bogus'], 'Upload a clear TPIN certificate.', $this->admin);

        $profile->refresh();
        $this->assertSame(BusinessProfile::VERIFICATION_CHANGES, $profile->verification_status);
        $this->assertSame(['documents'], $profile->verification_issues);
        $this->assertFalse($profile->is_active);
        $this->assertSame('pending', $profile->status);
        Mail::assertSent(BusinessVerificationMail::class, fn ($m) => $m->kind === BusinessVerificationMail::CHANGES);

        // Member edits and resubmits from the portal.
        $this->actingAs($profile->user);
        Filament::setCurrentPanel('member');
        Livewire::test(\App\Filament\Member\Resources\MyBusinessResource\Pages\EditMyBusiness::class, ['record' => $profile->getKey()])
            ->fillForm(['phone' => '+260 977 123456', 'short_description' => 'Updated description'])
            ->fillForm(['industry_sector' => 'Trade & Commerce'])
            ->fillForm(['business_activities' => ['Retailers']])
            ->call('save')
            ->assertHasNoFormErrors()
            ->callAction('resubmit');

        $profile->refresh();
        $this->assertSame('Updated description', $profile->short_description);
        $this->assertSame(['Retailers'], $profile->business_activities);
        $this->assertSame(BusinessProfile::VERIFICATION_RESUBMITTED, $profile->verification_status);
        $this->assertNotNull($profile->resubmitted_at);
        $this->assertFalse($profile->is_active);
    }

    public function test_admin_actions_approve_and_request_changes(): void
    {
        [$profile] = $this->applicant();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(\App\Filament\Resources\BusinessProfiles\Pages\ViewBusinessProfile::class, ['record' => $profile->getKey()])
            ->callAction('requestChanges', ['issues' => ['registration'], 'feedback' => 'PACRA number does not match.'])
            ->assertHasNoFormErrors();
        $this->assertSame(BusinessProfile::VERIFICATION_CHANGES, $profile->fresh()->verification_status);
        $this->assertSame($this->admin->id, $profile->fresh()->verified_by);

        Livewire::test(\App\Filament\Resources\BusinessProfiles\Pages\ViewBusinessProfile::class, ['record' => $profile->getKey()])
            ->callAction('approveDetails');
        $this->assertTrue($profile->fresh()->isEntityApproved());
        $this->assertNull($profile->fresh()->verification_feedback);
    }

    public function test_suspension_unlists_even_with_both_approvals(): void
    {
        Carbon::setTestNow('2026-06-01');
        [$profile, $invoice] = $this->applicant();
        MembershipSubscription::where('business_profile_id', $profile->id)->update(['year' => 2026]);
        app(BusinessVerificationService::class)->approve($profile, $this->admin);
        $this->onlinePayment($profile->fresh(), $invoice, 1800);
        $this->assertTrue($profile->fresh()->is_active);

        $service = app(MembershipStandingService::class);
        $service->run(Carbon::parse('2027-01-01'));
        $this->assertTrue($profile->fresh()->is_active, 'Renewal grace: still listed while the new year is unpaid');
        $service->run(Carbon::parse('2027-04-02'));

        $profile->refresh();
        $this->assertSame(BusinessProfile::STANDING_SUSPENDED, $profile->standing);
        $this->assertFalse($profile->is_active);
        $this->assertSame('suspended', $profile->status);
    }

    public function test_manual_hold_is_respected(): void
    {
        [$profile, $invoice] = $this->applicant();
        app(BusinessVerificationService::class)->approve($profile, $this->admin);
        $this->onlinePayment($profile->fresh(), $invoice, 1800);

        $profile->refresh()->forceFill(['status' => 'suspended'])->save();
        $profile->syncListing();

        $this->assertFalse($profile->fresh()->is_active);
        $this->assertSame('suspended', $profile->fresh()->status);
    }

    public function test_balance_due_and_renewal_figures(): void
    {
        [$profile, $invoice] = $this->applicant();
        $this->onlinePayment($profile, $invoice, 600);

        $profile->refresh();
        $this->assertEquals(600, (float) $profile->total_paid);
        $this->assertEquals(1200, $profile->balance);
        $this->assertSame('2027-04-09', $profile->balance_due_date?->toDateString());
        $this->assertSame('2028-01-01', $profile->renewal_date?->toDateString());

        $this->onlinePayment($profile->fresh(), $invoice, 1200);
        $this->assertEquals(0, $profile->fresh()->balance);
        $this->assertNull($profile->fresh()->balance_due_date);
    }
}
