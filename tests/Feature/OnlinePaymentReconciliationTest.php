<?php

namespace Tests\Feature;

use App\Filament\Member\Pages\MyPayments;
use App\Filament\Resources\BusinessPayments\Pages\CreateBusinessPayment;
use App\Filament\Resources\BusinessPayments\Pages\ListBusinessPayments;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\BusinessVerificationService;
use App\Services\LencoPaymentService;
use App\Services\LencoReconciliationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Online payments are saved before checkout so they can always be confirmed with Lenco later,
 * and payment / invoice figures can only change through settlement.
 */
class OnlinePaymentReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** Reference => Lenco status the fake gateway reports. */
    private array $lencoStatus = [];

    /** Reference => amount Lenco collected. */
    private array $lencoAmount = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        Carbon::setTestNow('2027-03-10 10:00');

        $this->admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);

        $test = $this;
        $this->app->instance(LencoPaymentService::class, new class($test) extends LencoPaymentService
        {
            public function __construct(private $test) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function getPublicKey(): string
            {
                return 'pk_test';
            }

            public function verifyTransaction(string $reference): array
            {
                $status = $this->test->statusFor($reference);

                return [
                    'verified' => $status === 'successful',
                    'status' => $status,
                    'amount' => $this->test->amountFor($reference),
                    'currency' => 'ZMW',
                    'channel' => 'Mobile Money',
                    'payload' => ['status' => true, 'data' => [
                        'id' => 'col_' . $reference, 'status' => $status, 'type' => 'mobile-money', 'amount' => (string) $this->test->amountFor($reference),
                        'fee' => '0.25', 'bearer' => 'merchant', 'lencoReference' => 'LNC-' . $reference, 'completedAt' => '2027-03-10T10:05:00Z',
                        'mobileMoneyDetails' => ['country' => 'zm', 'phone' => '260971234567', 'operator' => 'mtn', 'accountName' => 'JOHN BANDA', 'operatorTransactionId' => 'MP240310.1005'],
                    ]],
                    'message' => $status === 'successful' ? 'ok' : "Payment has not completed yet (status: {$status}).",
                ];
            }
        });
    }

    public function statusFor(string $reference): string
    {
        return $this->lencoStatus[$reference] ?? 'not-found';
    }

    public function amountFor(string $reference): float
    {
        return (float) ($this->lencoAmount[$reference] ?? 0);
    }

    private function member(float $fee = 1000): array
    {
        $tier = MembershipTier::firstOrCreate(['code' => 'chamber-a'], [
            'class' => 'chamber', 'name' => 'Category A', 'annual_fee' => $fee, 'is_active' => true,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $profile = BusinessProfile::factory()->create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'standing' => BusinessProfile::STANDING_PENDING,
            'annual_fee' => $fee,
            'total_paid' => 0,
            'status' => 'pending',
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'document_paths' => json_encode(['tpin_certificate' => 'documents/tpin.pdf']),
        ]);
        $invoice = Invoice::create([
            'profile_id' => $profile->id, 'amount' => $fee, 'status' => 'Unpaid',
            'invoice_number' => 'INV-' . $profile->id, 'due_date' => '2027-04-09',
        ]);
        MembershipSubscription::openFor($profile, 2027, $invoice, $fee);

        return [$profile, $invoice, $user];
    }

    public function test_checkout_is_saved_before_payment_and_browser_confirmation_approves_it(): void
    {
        [$profile, $invoice, $user] = $this->member();

        $res = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 500])->assertOk();
        $reference = $res->json('reference');

        $payment = BusinessPayment::where('gateway_reference', $reference)->firstOrFail();
        $this->assertSame('initiated', $payment->status);
        $this->assertSame($invoice->id, $payment->invoice_id);

        $this->lencoStatus[$reference] = 'successful';
        $this->lencoAmount[$reference] = 500;
        $this->actingAs($user)->postJson(route('payments.lenco.verify'), ['reference' => $reference])->assertOk()->assertJson(['ok' => true]);

        $profile->refresh();
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertEquals(500, (float) $profile->total_paid);
        $this->assertTrue($profile->isListed());
        $this->assertSame('Partially Paid', $invoice->fresh()->status);
    }

    public function test_default_amount_is_the_remaining_balance(): void
    {
        [$profile, , $user] = $this->member();
        $profile->update(['total_paid' => 400]);

        $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id])->assertOk()->assertJson(['amount' => 600]);
    }

    public function test_payment_lost_by_the_browser_is_confirmed_by_the_scheduler(): void
    {
        [$profile, , $user] = $this->member();
        $reference = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 1000])->json('reference');

        // Browser never calls verify (tab closed). Lenco later reports success.
        $this->lencoStatus[$reference] = 'successful';
        $this->lencoAmount[$reference] = 1000;
        $this->artisan('payments:reconcile-lenco')->assertSuccessful();

        $this->assertSame('verified', BusinessPayment::where('gateway_reference', $reference)->value('status'));
        $this->assertEquals(1000, (float) $profile->fresh()->total_paid);
    }

    public function test_closed_checkout_is_hidden_but_a_late_mobile_money_success_still_counts(): void
    {
        [$profile, , $user] = $this->member();
        $reference = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 600])->json('reference');

        $this->actingAs($user)->postJson(route('payments.lenco.abandon'), ['reference' => $reference])->assertOk();
        $this->assertSame('failed', BusinessPayment::where('gateway_reference', $reference)->value('status'));

        $this->lencoStatus[$reference] = 'successful';
        $this->lencoAmount[$reference] = 600;
        app(LencoReconciliationService::class)->reconcilePending();

        $this->assertSame('verified', BusinessPayment::where('gateway_reference', $reference)->value('status'));
        $this->assertEquals(600, (float) $profile->fresh()->total_paid);
    }

    public function test_unconfirmed_checkouts_expire_after_48_hours(): void
    {
        [$profile, , $user] = $this->member();
        $reference = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 600])->json('reference');

        Carbon::setTestNow(now()->addHours(49));
        $counts = app(LencoReconciliationService::class)->reconcilePending();

        $this->assertSame(1, $counts['abandoned']);
        $this->assertSame('failed', BusinessPayment::where('gateway_reference', $reference)->value('status'));
        $this->assertEquals(0, (float) $profile->fresh()->total_paid);
    }

    public function test_member_cannot_touch_another_members_checkout(): void
    {
        [$profile, , $user] = $this->member();
        $reference = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 600])->json('reference');
        $other = User::factory()->create(['email_verified_at' => now()]);

        $this->lencoStatus[$reference] = 'successful';
        $this->actingAs($other)->postJson(route('payments.lenco.verify'), ['reference' => $reference])->assertNotFound();
        $this->actingAs($other)->postJson(route('payments.lenco.abandon'), ['reference' => $reference])->assertOk();

        $this->assertSame('initiated', BusinessPayment::where('gateway_reference', $reference)->value('status'));
    }

    public function test_admin_checks_with_lenco_and_records_by_reference(): void
    {
        [$profile] = $this->member();
        $payment = app(\App\Services\PaymentSettlementService::class)->initiateLencoPayment($profile, null, 300);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        // Not paid yet: stays unconfirmed.
        Livewire::test(ListBusinessPayments::class)->callTableAction('checkLenco', $payment)->assertNotified('Not confirmed by Lenco');
        $this->assertSame('initiated', $payment->fresh()->status);

        $this->lencoStatus[$payment->gateway_reference] = 'successful';
        $this->lencoAmount[$payment->gateway_reference] = 300;
        Livewire::test(ListBusinessPayments::class)->callTableAction('checkLenco', $payment)->assertNotified('Payment confirmed');
        $this->assertSame('verified', $payment->fresh()->status);

        // A payment the system never saw, found in the Lenco dashboard.
        $this->lencoStatus['LENCO-EXT-1'] = 'successful';
        $this->lencoAmount['LENCO-EXT-1'] = 200;
        Livewire::test(ListBusinessPayments::class)
            ->callAction('recordLenco', ['profile_id' => $profile->id, 'reference' => 'LENCO-EXT-1'])
            ->assertHasNoActionErrors();

        $this->assertEquals(500, (float) $profile->fresh()->total_paid);
        $this->assertSame('verified', BusinessPayment::where('gateway_reference', 'LENCO-EXT-1')->value('status'));

        // An unknown reference is refused and records nothing.
        Livewire::test(ListBusinessPayments::class)
            ->callAction('recordLenco', ['profile_id' => $profile->id, 'reference' => 'NOPE']);
        $this->assertDatabaseMissing('business_payments', ['gateway_reference' => 'NOPE']);
    }

    public function test_manual_payment_from_admin_updates_balance_and_invoice(): void
    {
        [$profile, $invoice] = $this->member();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(CreateBusinessPayment::class)
            ->fillForm(['profile_id' => $profile->id, 'amount' => 1000, 'payment_date' => '2027-03-10', 'payment_method' => 'Cash', 'approve_now' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $payment = BusinessPayment::where('profile_id', $profile->id)->firstOrFail();
        $this->assertSame('verified', $payment->status);
        $this->assertNotNull($payment->receipt_pdf_path);
        $this->assertEquals(1000, (float) $profile->fresh()->total_paid);
        $this->assertSame('Paid', $invoice->fresh()->status);

        // Approved payments are locked against edits and deletes.
        $this->get(\App\Filament\Resources\BusinessPayments\BusinessPaymentResource::getUrl('edit', ['record' => $payment]))->assertForbidden();
    }

    public function test_manual_payment_can_wait_for_approval(): void
    {
        [$profile] = $this->member();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(CreateBusinessPayment::class)
            ->fillForm(['profile_id' => $profile->id, 'amount' => 300, 'payment_date' => '2027-03-10', 'payment_method' => 'Cheque', 'approve_now' => false])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('pending_verification', BusinessPayment::where('profile_id', $profile->id)->value('status'));
        $this->assertEquals(0, (float) $profile->fresh()->total_paid);
    }

    public function test_invoice_status_cannot_be_edited_by_hand(): void
    {
        [, $invoice] = $this->member();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(EditInvoice::class, ['record' => $invoice->getKey()])
            ->fillForm(['status' => 'Paid', 'amount' => 1000])
            ->call('save');

        $this->assertSame('Unpaid', $invoice->fresh()->status);
    }

    public function test_member_sees_unconfirmed_payment_and_can_check_it(): void
    {
        [$profile, , $user] = $this->member();
        $payment = app(\App\Services\PaymentSettlementService::class)->initiateLencoPayment($profile, null, 700);
        $this->actingAs($user);
        Filament::setCurrentPanel('member');

        Livewire::test(MyPayments::class)
            ->set('activeTab', 'payments')
            ->assertSee('Confirming with Lenco')
            ->call('checkLencoPayment', $payment->id)
            ->assertNotified('Not confirmed yet');

        $this->lencoStatus[$payment->gateway_reference] = 'successful';
        $this->lencoAmount[$payment->gateway_reference] = 700;
        Livewire::test(MyPayments::class)->call('checkLencoPayment', $payment->id)->assertNotified('Payment confirmed');
        $this->assertEquals(700, (float) $profile->fresh()->total_paid);
    }

    public function test_business_pages_render_with_documents_and_figures(): void
    {
        [$profile, , $user] = $this->member();
        app(BusinessVerificationService::class)->requestChanges($profile, ['documents'], 'Upload a clear TPIN certificate.', $this->admin);

        $this->actingAs($this->admin)
            ->get(\App\Filament\Resources\BusinessProfiles\BusinessProfileResource::getUrl('view', ['record' => $profile], panel: 'admin'))
            ->assertOk()
            ->assertSee('href="/storage/documents/tpin.pdf"', false)
            ->assertSee('Not uploaded')
            ->assertSee('Changes requested')
            ->assertSee('Balance due by');

        $this->actingAs($this->admin)
            ->get(\App\Filament\Resources\BusinessProfiles\BusinessProfileResource::getUrl('edit', ['record' => $profile], panel: 'admin'))
            ->assertOk()
            ->assertSee('href="/storage/documents/tpin.pdf"', false);

        $this->actingAs($user)
            ->get(\App\Filament\Member\Resources\MyBusinessResource::getUrl('view', ['record' => $profile], panel: 'member'))
            ->assertOk()
            ->assertSee('What the Secretariat needs from you')
            ->assertSee('Upload a clear TPIN certificate.')
            ->assertSee('href="/storage/documents/tpin.pdf"', false)
            ->assertSee('ZMW 1,000.00');

        Filament::setCurrentPanel('member');
        Livewire::test(\App\Filament\Member\Widgets\MyBusinessesOverview::class)
            ->assertSee($profile->company_name)
            ->assertSee('Details · Changes needed')
            ->assertSee('Pay balance · ZMW 1,000.00')
            ->assertSee('Next: Update your details as requested and resubmit');

        foreach ([\App\Filament\Member\Resources\MyBusinessResource::getUrl('index', panel: 'member'), \App\Filament\Member\Resources\MyBusinessResource::getUrl('edit', ['record' => $profile], panel: 'member')] as $url) {
            $this->actingAs($user)->get($url)->assertOk()->assertSee($profile->company_name);
        }
    }

    public function test_logo_saved_with_absolute_app_url_is_served_relative(): void
    {
        [$profile] = $this->member();
        Storage::disk('public')->put('logos/a.jpg', 'x');
        $profile->forceFill(['logo_url' => 'http://localhost:8000/storage/logos/a.jpg'])->saveQuietly();

        $this->assertSame('/storage/logos/a.jpg', $profile->fresh()->logo_url);
    }

    public function test_lenco_payment_generates_a_private_official_receipt_with_lenco_details(): void
    {
        [$profile, $invoice, $user] = $this->member();
        $reference = $this->actingAs($user)->postJson(route('payments.lenco.initiate'), ['profile_id' => $profile->id, 'amount' => 600])->json('reference');
        $this->lencoStatus[$reference] = 'successful';
        $this->lencoAmount[$reference] = 600;

        $receiptUrl = $this->actingAs($user)->postJson(route('payments.lenco.verify'), ['reference' => $reference])->assertOk()->json('receipt_url');
        $payment = BusinessPayment::where('gateway_reference', $reference)->firstOrFail();

        // Stored privately, never on the public disk.
        Storage::disk('local')->assertExists($payment->receipt_pdf_path);
        Storage::disk('public')->assertMissing($payment->receipt_pdf_path);

        // Owner downloads it right after paying; nobody else can.
        $download = $this->actingAs($user)->get($receiptUrl)->assertOk();
        $this->assertStringContainsString($payment->receipt_number, (string) $download->headers->get('content-disposition'));
        $this->actingAs(User::factory()->create())->get($receiptUrl)->assertForbidden();

        // Emailed with the PDF attached.
        Mail::assertSent(\App\Mail\PaymentReceiptMail::class, fn ($mail) => count($mail->attachments()) === 1);

        // Built from Lenco's confirmed transaction.
        $html = view('pdfs.payment-receipt', ['profile' => $profile->fresh(), 'payment' => $payment->fresh()])->render();
        foreach (['RCP-2027-', 'CONFIRMED BY LENCO', 'Online via Lenco · Mobile Money', 'MTN 260••••••567', 'JOHN BANDA', 'LNC-' . $reference, 'MP240310.1005', $invoice->invoice_number, 'ZMW 600.00', 'ZMW 400.00'] as $text) {
            $this->assertStringContainsString($text, $html, "Receipt is missing: {$text}");
        }
        $this->assertStringNotContainsString('260971234567', $html, 'Full phone number must be masked');
    }

    public function test_missing_receipt_file_is_rebuilt_on_download(): void
    {
        [$profile, , $user] = $this->member();
        $payment = app(\App\Services\PaymentSettlementService::class)->initiateLencoPayment($profile, null, 300);
        $this->lencoStatus[$payment->gateway_reference] = 'successful';
        $this->lencoAmount[$payment->gateway_reference] = 300;
        app(LencoReconciliationService::class)->confirm($payment);

        Storage::disk('local')->delete($payment->fresh()->receipt_pdf_path);

        $this->actingAs($user)->get(route('profile.business.receipt.download', $payment))->assertOk();
        Storage::disk('local')->assertExists($payment->fresh()->receipt_pdf_path);
    }
}
