<?php

namespace Tests\Feature\Finance;

use App\Models\Account;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\CostCentre;
use App\Models\EventOrder;
use App\Models\FinancialYear;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Services\Finance\AutoPostingService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\TrialBalanceService;
use App\Services\MembershipStandingService;
use App\Services\PaymentSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        Carbon::setTestNow('2027-03-10 12:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function ledger(): LedgerService
    {
        return app(LedgerService::class);
    }

    private function balance(string $key, ?BusinessProfile $profile = null): float
    {
        return $this->ledger()->balance(Account::system($key), businessProfileId: $profile?->id);
    }

    /** A new member invoiced for the subscription, plus the registration fee when given. */
    private function member(float $registrationFee = 0, bool $invoiceRegistration = true): array
    {
        $tier = MembershipTier::firstOrCreate(['code' => 'chamber-a'], [
            'class' => MembershipTier::CLASS_CHAMBER, 'name' => 'Category A', 'annual_fee' => 1800, 'is_active' => true,
        ]);
        $profile = BusinessProfile::factory()->create([
            'membership_tier_id' => $tier->id, 'membership_class' => MembershipTier::CLASS_CHAMBER,
            'standing' => BusinessProfile::STANDING_PENDING, 'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'annual_fee' => 1800, 'total_paid' => 0, 'registration_fee' => $registrationFee,
        ]);

        $invoice = DB::transaction(function () use ($profile, $registrationFee, $invoiceRegistration) {
            $invoice = Invoice::create([
                'profile_id' => $profile->id, 'amount' => 1800 + ($invoiceRegistration ? $registrationFee : 0), 'status' => 'Unpaid',
                'invoice_number' => 'INV-T-' . $profile->id, 'due_date' => now()->addDays(30)->toDateString(),
            ]);
            MembershipSubscription::openFor($profile, (int) now()->year, $invoice, 1800);

            return $invoice;
        });

        return [$profile->fresh(), $invoice];
    }

    private function pay(BusinessProfile $profile, float $amount, string $method = 'Bank Transfer'): BusinessPayment
    {
        $payment = BusinessPayment::create([
            'profile_id' => $profile->id, 'amount' => $amount, 'payment_method' => $method, 'gateway' => 'manual',
            'status' => 'pending_verification', 'reference' => 'REF-' . uniqid(), 'payment_date' => now()->toDateString(),
        ]);

        return app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, null, $method);
    }

    private function assertBooksBalance(): void
    {
        $tb = app(TrialBalanceService::class)->build(FinancialYear::forDate(now()));
        $this->assertTrue($tb['balanced'], "Trial balance is out: {$tb['debit']} vs {$tb['credit']}");
    }

    public function test_invoice_is_split_into_subscription_and_registration_and_payment_clears_it(): void
    {
        [$profile, $invoice] = $this->member(100);

        $entry = JournalEntry::where('source_type', $invoice->getMorphClass())->where('source_id', $invoice->id)->firstOrFail();
        $this->assertSame(JournalEntry::POSTED, $entry->status);
        $this->assertSame('JV-2027-00001', $entry->number);
        $this->assertEquals(1900, $this->balance('member_receivables', $profile));
        $this->assertEquals(1800, $this->balance('subscription_income'));
        $this->assertEquals(100, $this->balance('registration_income'));

        $this->pay($profile, 1900);

        $this->assertEquals(0, $this->balance('member_receivables', $profile));
        $this->assertEquals(1900, $this->balance('bank'));
        $this->assertEquals(1800, $this->balance('subscription_income'), 'payment must not book income twice');
        $this->assertBooksBalance();
    }

    public function test_overpayment_is_held_as_credit_and_used_by_next_years_invoice(): void
    {
        [$profile] = $this->member();
        $this->pay($profile, 2000, 'Cash');

        $this->assertEquals(2000, $this->balance('cash'));
        $this->assertEquals(200, $this->balance('member_credits', $profile));

        Carbon::setTestNow('2028-01-01 08:00');
        $this->assertTrue(app(MembershipStandingService::class)->openYear($profile->fresh(), 2028));

        $this->assertEquals(1600, $this->balance('member_receivables', $profile));
        $this->assertEquals(0, $this->balance('member_credits', $profile));
        $this->assertEquals(1800, $this->ledger()->balance(Account::system('subscription_income'), Carbon::parse('2028-12-31'), Carbon::parse('2028-01-01')));
        $this->assertBooksBalance();
    }

    public function test_charges_that_were_never_invoiced_become_income_when_paid(): void
    {
        [$profile] = $this->member(100, invoiceRegistration: false);

        $this->pay($profile, 1900);

        $this->assertEquals(100, $this->balance('registration_income'));
        $this->assertEquals(0, $this->balance('member_credits', $profile));
        $this->assertEquals(0, $this->balance('member_receivables', $profile));
    }

    public function test_posted_entries_cannot_change_and_are_cancelled_by_reversal(): void
    {
        [, $invoice] = $this->member();
        $entry = JournalEntry::where('source_id', $invoice->id)->where('source_type', $invoice->getMorphClass())->firstOrFail();

        try {
            $entry->update(['description' => 'changed']);
            $this->fail('A posted entry was edited.');
        } catch (RuntimeException) {
        }
        try {
            $entry->lines()->first()->update(['debit' => 1]);
            $this->fail('A posted line was edited.');
        } catch (RuntimeException) {
        }
        $this->expectExceptionObject(new RuntimeException('A posted journal entry cannot be deleted. Reverse it instead.'));
        try {
            $entry->delete();
        } finally {
            $reversal = $this->ledger()->reverse($entry, 'Issued in error');
            $this->assertSame(JournalEntry::REVERSED, $entry->fresh()->status);
            $this->assertSame($entry->id, $reversal->reversal_of_id);
            $this->assertEquals(0, $this->balance('member_receivables'));
            $this->assertEquals(0, $this->balance('subscription_income'));
        }
    }

    public function test_manual_journals_must_balance_and_closed_years_refuse_postings(): void
    {
        $bank = Account::system('bank')->id;
        $rent = Account::where('code', '5100')->value('id');

        try {
            $this->ledger()->createDraft(['entry_date' => now(), 'description' => 'Rent'], [
                ['account_id' => $rent, 'debit' => 500], ['account_id' => $bank, 'credit' => 450],
            ]);
            $this->fail('An unbalanced entry was accepted.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('must be equal', collect($e->errors())->flatten()->first());
        }

        $draft = $this->ledger()->createDraft(['entry_date' => '2026-12-20', 'description' => 'December rent'], [
            ['account_id' => $rent, 'debit' => 500], ['account_id' => $bank, 'credit' => 500],
        ]);
        $this->assertNull($draft->number);

        FinancialYear::forDate('2026-06-01')->update(['status' => FinancialYear::CLOSED]);
        $this->expectException(ValidationException::class);
        $this->ledger()->postDraft($draft);
    }

    public function test_automatic_postings_for_a_closed_year_go_to_today(): void
    {
        FinancialYear::forDate('2026-06-01')->update(['status' => FinancialYear::CLOSED]);
        [$profile] = $this->member();

        $payment = BusinessPayment::create([
            'profile_id' => $profile->id, 'amount' => 1800, 'payment_method' => 'Cash', 'gateway' => 'manual',
            'status' => 'pending_verification', 'reference' => 'LATE', 'payment_date' => '2026-12-30',
        ]);
        app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, null, 'Cash');

        $entry = JournalEntry::where('source_type', $payment->getMorphClass())->where('source_id', $payment->id)->firstOrFail();
        $this->assertSame('2027-03-10', $entry->entry_date->toDateString());
    }

    public function test_event_sales_refunds_and_print_fees_post_to_the_events_cost_centre(): void
    {
        $event = ChamberEvent::create(['title' => 'Livingstone Business EXPO', 'type' => 'Expo', 'event_date' => now()->addMonth(), 'description' => 'Expo']);
        $order = EventOrder::create([
            'reference' => EventOrder::newReference(), 'chamber_event_id' => $event->id, 'buyer_name' => 'Guest', 'buyer_email' => 'g@example.com',
            'total' => 500, 'status' => EventOrder::STATUS_PENDING,
        ]);
        $order->update(['status' => EventOrder::STATUS_PAID, 'payment_method' => EventOrder::METHOD_LENCO, 'paid_at' => now()]);

        $centre = CostCentre::where('chamber_event_id', $event->id)->firstOrFail();
        $this->assertEquals(500, $this->balance('lenco'));
        $this->assertEquals(500, $this->balance('event_income'));
        $this->assertTrue(Account::system('event_income')->lines()->where('cost_centre_id', $centre->id)->exists());

        $order->update(['status' => EventOrder::STATUS_REFUNDED, 'refund_method' => 'bank_transfer', 'refunded_at' => now()]);
        $this->assertEquals(0, $this->balance('event_income'));
        $this->assertEquals(-500, $this->balance('bank'));

        $ticket = $order->tickets()->create(['chamber_event_id' => $event->id, 'code' => 'ABCD-1234', 'qr_token' => 'tok', 'attendee_name' => 'Guest', 'status' => 'valid']);
        $ticket->printCharges()->create(['amount' => 20, 'method' => 'cash']);
        $ticket->printCharges()->create(['amount' => 0, 'method' => 'waived']);
        $this->assertEquals(20, $this->balance('print_fee_income'));
        $this->assertBooksBalance();
    }

    public function test_backfill_posts_missing_records_once(): void
    {
        [$profile] = $this->member(100);
        $this->pay($profile, 1900);
        DB::table('journal_lines')->delete();
        DB::table('journal_entries')->delete();

        $counts = app(AutoPostingService::class)->backfill();
        $this->assertSame(1, $counts['invoices']);
        $this->assertSame(1, $counts['payments']);
        $this->assertEquals(0, $this->balance('member_receivables', $profile));
        $this->assertEquals(1800, $this->balance('subscription_income'));

        $again = app(AutoPostingService::class)->backfill();
        $this->assertSame(0, array_sum($again));
        $this->artisan('finance:backfill', ['--dry-run' => true])->assertSuccessful();
        $this->assertBooksBalance();
    }
}
