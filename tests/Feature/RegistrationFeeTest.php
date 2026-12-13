<?php

namespace Tests\Feature;

use App\Filament\Member\Resources\MyBusinessResource\Pages\ListMyBusinesses;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\User;
use App\Services\PaymentSettlementService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The one-time registration fee (setting membership.registration_fee, ZMW 100) is charged on a new
 * member's first invoice and must be paid, together with 50% of the subscription, before listing.
 */
class RegistrationFeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Setting::create(['key' => 'membership.registration_fee', 'value' => '100']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function tier(): MembershipTier
    {
        return MembershipTier::create([
            'class' => MembershipTier::CLASS_CHAMBER, 'code' => 'chamber-a', 'name' => 'Category A',
            'employee_band' => 'Up to 10 employees', 'max_employees' => 10, 'annual_fee' => 1800, 'is_active' => true,
        ]);
    }

    /** A new applicant with approved details and the first invoice (1800 subscription + 100 registration). */
    private function applicant(): array
    {
        $tier = $this->tier();
        $profile = BusinessProfile::factory()->create([
            'membership_tier_id' => $tier->id,
            'membership_class' => MembershipTier::CLASS_CHAMBER,
            'standing' => BusinessProfile::STANDING_PENDING,
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'annual_fee' => 1800,
            'registration_fee' => 100,
            'total_paid' => 0,
        ]);
        $invoice = Invoice::create([
            'profile_id' => $profile->id, 'amount' => 1900, 'status' => 'Unpaid',
            'invoice_number' => 'INV-TEST-001', 'due_date' => now()->addDays(30)->toDateString(),
        ]);
        MembershipSubscription::openFor($profile, (int) now()->year, $invoice, 1800);

        return [$profile, $invoice];
    }

    private function pay(BusinessProfile $profile, Invoice $invoice, float $amount): void
    {
        $payment = BusinessPayment::create([
            'profile_id' => $profile->id, 'invoice_id' => $invoice->id, 'amount' => $amount,
            'payment_method' => 'Bank Transfer', 'gateway' => 'manual', 'status' => 'pending_verification',
            'reference' => 'REF-'.uniqid(), 'payment_date' => now()->toDateString(),
        ]);
        app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, null, 'Bank Transfer');
    }

    public function test_new_business_is_invoiced_the_registration_fee(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->tier();
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]));
        Filament::setCurrentPanel('member');

        $lw = Livewire::test(ListMyBusinesses::class)
            ->mountAction('registerBusiness')
            ->fillForm(['number_of_employees' => 5])
            ->fillForm([
                'company_name' => 'Fee Co', 'industry_sector' => 'Trade & Commerce', 'member_type' => 'Ordinary',
                'short_description' => 'We trade.', 'contact_email' => 'a@b.co', 'phone' => '0970000000',
                'address' => 'Mosi-oa-Tunya Rd', 'owner_director_name' => 'Jane', 'owner_director_phone' => '0970000001',
                'tpin' => '1234567890', 'business_activities' => ['Retailers'],
                'contact_role' => 'Owner', 'registration_category' => 'micro',
                'doc_id_document' => \Illuminate\Http\UploadedFile::fake()->create('id.pdf', 20, 'application/pdf'),
                'doc_tpin_certificate' => \Illuminate\Http\UploadedFile::fake()->create('tpin.pdf', 20, 'application/pdf'),
                'doc_zra_tax_clearance' => \Illuminate\Http\UploadedFile::fake()->create('tc.pdf', 20, 'application/pdf'),
                'doc_hawker_licence' => \Illuminate\Http\UploadedFile::fake()->create('hawker.pdf', 20, 'application/pdf'),
            ]);
        // Freeze the date after uploading: the fee is pro-rated by the month the business registers.
        Carbon::setTestNow('2027-03-10 12:00');
        $lw->callMountedAction()->assertHasNoFormErrors();

        $profile = BusinessProfile::where('company_name', 'Fee Co')->firstOrFail();
        $this->assertEquals(1800, (float) $profile->annual_fee);
        $this->assertEquals(100, (float) $profile->registration_fee);
        $this->assertEquals(1900, (float) $profile->invoices()->first()->amount, 'Invoice = subscription + registration fee');
        $this->assertEquals(1800, (float) $profile->subscriptions()->first()->amount_due, 'Subscription year excludes the registration fee');
        $this->assertEquals(1900, $profile->balance);
        $this->assertEquals(1000, $profile->amount_to_list);
    }

    public function test_half_the_subscription_without_the_registration_fee_does_not_list(): void
    {
        Carbon::setTestNow('2027-03-10 12:00');
        [$profile, $invoice] = $this->applicant();

        $this->pay($profile, $invoice, 900);

        $profile->refresh();
        $this->assertEquals(100, (float) $profile->registration_fee_paid, 'Registration fee is settled first');
        $this->assertEquals(800, (float) $profile->total_paid);
        $this->assertFalse($profile->isPaymentApproved());
        $this->assertFalse($profile->is_active);
        $this->assertEquals(1000, $profile->balance);
        $this->assertEquals(100, $profile->amount_to_list);

        // With only the subscription short, the blocker names the threshold.
        $this->assertContains('Pay at least 50% of the annual fee', $profile->listingBlockers());

        // Topping up to registration fee + 50% lists the business.
        $this->pay($profile->fresh(), $invoice, 100);
        $profile->refresh();
        $this->assertTrue($profile->is_active);
        $this->assertSame('Partially Paid', $invoice->fresh()->status);
    }

    public function test_paying_the_whole_invoice_settles_both(): void
    {
        Carbon::setTestNow('2027-03-10 12:00');
        [$profile, $invoice] = $this->applicant();
        $this->assertContains('Pay the ZMW 100 registration fee and at least 50% of the annual fee', $profile->listingBlockers());

        $this->pay($profile, $invoice, 1900);

        $profile->refresh();
        $this->assertEquals(0, $profile->registration_outstanding);
        $this->assertEquals(1800, (float) $profile->total_paid);
        $this->assertEquals(0, $profile->balance);
        $this->assertTrue($profile->is_active);
        $this->assertSame(BusinessProfile::STANDING_GOOD, $profile->standing);
        $this->assertSame(BusinessProfile::PAYMENT_PAID, $profile->paymentApprovalState());
        $this->assertSame('Paid', $invoice->fresh()->status);
    }

    public function test_paying_only_the_registration_fee_does_not_list(): void
    {
        Carbon::setTestNow('2027-03-10 12:00');
        [$profile, $invoice] = $this->applicant();

        $this->pay($profile, $invoice, 100);

        $profile->refresh();
        $this->assertEquals(0, $profile->registration_outstanding);
        $this->assertEquals(0, (float) $profile->total_paid);
        $this->assertFalse($profile->is_active);
        $this->assertSame(BusinessProfile::PAYMENT_PARTIAL, $profile->paymentApprovalState());
    }

    public function test_businesses_created_by_an_admin_are_charged_the_registration_fee(): void
    {
        $page = new \App\Filament\Resources\BusinessProfiles\Pages\CreateBusinessProfile();
        $mutate = new \ReflectionMethod($page, 'mutateFormDataBeforeCreate');

        $data = $mutate->invoke($page, ['company_name' => 'Admin Added Ltd']);
        $this->assertSame(100.0, (float) $data['registration_fee']);
        $this->assertSame(0, (int) $data['registration_fee_paid']);

        // An admin can still enter a different amount on the form.
        $this->assertSame(50, (int) $mutate->invoke($page, ['registration_fee' => 50])['registration_fee']);

        $profile = BusinessProfile::factory()->create([
            'annual_fee' => 1800, 'total_paid' => 1800,
            'registration_fee' => $data['registration_fee'], 'registration_fee_paid' => 0,
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
        ]);
        $this->assertFalse($profile->isPaymentApproved(), 'Unpaid registration fee must block listing.');
    }
}
