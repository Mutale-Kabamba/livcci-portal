<?php

namespace Tests\Feature\Finance;

use App\Filament\Resources\BankAccounts\Pages\ReconcileBankAccount;
use App\Filament\Resources\PaymentVouchers\Pages\CreatePaymentVoucher;
use App\Filament\Resources\PaymentVouchers\Pages\ListPaymentVouchers;
use App\Filament\Resources\PaymentVouchers\Pages\ViewPaymentVoucher;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Models\BoardMember;
use App\Models\CostCentre;
use App\Models\JournalEntry;
use App\Models\Payee;
use App\Models\PaymentVoucher;
use App\Models\User;
use App\Services\Finance\BankReconciliationService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\PaymentVoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentsAndBankTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    private BankAccount $bank;

    private Payee $payee;

    private int $rent;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 10:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
        $this->bank = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'bank'))->firstOrFail();
        $this->payee = Payee::create(['name' => 'Zambezi Properties Ltd', 'kind' => 'supplier']);
        $this->rent = Account::where('code', '5100')->value('id');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function signatories(): array
    {
        return [
            BoardMember::create(['name' => 'President One', 'position' => 'president', 'is_active' => true, 'is_bank_signatory' => true])->id,
            BoardMember::create(['name' => 'Treasurer Two', 'position' => 'treasurer', 'is_active' => true, 'is_bank_signatory' => true])->id,
        ];
    }

    private function voucher(float $amount = 2500): PaymentVoucher
    {
        return app(PaymentVoucherService::class)->saveDraft([
            'voucher_date' => now()->toDateString(), 'payee_id' => $this->payee->id, 'bank_account_id' => $this->bank->id,
            'description' => 'May office rent',
        ], [['account_id' => $this->rent, 'cost_centre_id' => CostCentre::byCode('ADM')->id, 'amount' => $amount]], null, $this->treasurer);
    }

    public function test_voucher_is_approved_then_paid_under_two_signatures_and_posted(): void
    {
        [$one, $two] = $this->signatories();
        $voucher = $this->voucher();
        $service = app(PaymentVoucherService::class);
        $this->assertSame('PV-2027-00001', $voucher->number);

        try {
            $service->release($voucher, ['payment_method' => 'eft', 'payment_reference' => 'T1', 'paid_on' => now()->toDateString(), 'signatory_one_id' => $one, 'signatory_two_id' => $two]);
            $this->fail('An unapproved voucher was paid.');
        } catch (ValidationException) {
        }

        $service->approve($voucher, $this->treasurer);

        try {
            $service->release($voucher->fresh(), ['payment_method' => 'eft', 'payment_reference' => 'T1', 'paid_on' => now()->toDateString(), 'signatory_one_id' => $one, 'signatory_two_id' => $one]);
            $this->fail('One person signed twice.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Two different signatories', collect($e->errors())->flatten()->first());
        }

        $outsider = BoardMember::create(['name' => 'Member at Large', 'position' => 'member_at_large', 'is_active' => true]);
        try {
            $service->release($voucher->fresh(), ['payment_method' => 'eft', 'payment_reference' => 'T1', 'paid_on' => now()->toDateString(), 'signatory_one_id' => $one, 'signatory_two_id' => $outsider->id]);
            $this->fail('A non-signatory signed.');
        } catch (ValidationException) {
        }

        $paid = $service->release($voucher->fresh(), ['payment_method' => 'eft', 'payment_reference' => 'EFT-7781', 'paid_on' => now()->toDateString(), 'signatory_one_id' => $one, 'signatory_two_id' => $two], $this->treasurer);

        $this->assertSame(PaymentVoucher::PAID, $paid->status);
        $ledger = app(LedgerService::class);
        $this->assertEquals(2500, $ledger->balance(Account::find($this->rent)));
        $this->assertEquals(-2500, $ledger->balance($this->bank->account));
        $this->assertSame('EFT-7781', $paid->journalEntry->reference);

        app(PaymentVoucherService::class)->void($paid, 'Transfer bounced');
        $this->assertSame(PaymentVoucher::VOID, $paid->fresh()->status);
        $this->assertSame(JournalEntry::REVERSED, $paid->journalEntry->fresh()->status);
        $this->assertEquals(0, $ledger->balance(Account::find($this->rent)));
    }

    public function test_large_payments_need_a_board_resolution(): void
    {
        $voucher = $this->voucher(PaymentVoucherService::DEFAULT_LIMIT + 1);

        $this->expectException(ValidationException::class);
        try {
            app(PaymentVoucherService::class)->approve($voucher);
        } finally {
            $this->assertSame(PaymentVoucher::DRAFT, $voucher->fresh()->status);
            app(PaymentVoucherService::class)->approve($voucher->fresh(), null, 'BR/2027/04');
            $this->assertSame('BR/2027/04', $voucher->fresh()->board_resolution_ref);
            app(PaymentVoucherService::class)->approve($voucher->fresh()); // already approved: throws
        }
    }

    public function test_voucher_screens_create_approve_pay_and_print(): void
    {
        [$one, $two] = $this->signatories();
        $this->actingAs($this->treasurer);

        Livewire::test(CreatePaymentVoucher::class)
            ->fillForm([
                'voucher_date' => '2027-05-10', 'payee_id' => $this->payee->id, 'bank_account_id' => $this->bank->id,
                'description' => 'May office rent',
                'lines' => [['account_id' => $this->rent, 'cost_centre_id' => null, 'description' => null, 'amount' => 2500]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $voucher = PaymentVoucher::firstOrFail();

        Livewire::test(ListPaymentVouchers::class)->callTableAction('approve', $voucher);
        $this->assertSame(PaymentVoucher::APPROVED, $voucher->fresh()->status);

        Livewire::test(ListPaymentVouchers::class)->callTableAction('release', $voucher, [
            'payment_method' => 'cheque', 'payment_reference' => '000123', 'paid_on' => '2027-05-11', 'signatory_one_id' => $one, 'signatory_two_id' => $two,
        ])->assertHasNoTableActionErrors();
        $this->assertSame(PaymentVoucher::PAID, $voucher->fresh()->status);

        Livewire::test(ViewPaymentVoucher::class, ['record' => $voucher->id])->callAction('print')->assertFileDownloaded('PV-2027-00001.pdf');

        foreach (['/admin/payment-vouchers', '/admin/payment-vouchers/create', "/admin/payment-vouchers/{$voucher->id}", '/admin/payees',
            '/admin/bank-accounts', "/admin/bank-accounts/{$this->bank->id}/reconcile"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_statement_import_auto_match_booking_and_reconciliation(): void
    {
        [$one, $two] = $this->signatories();
        $service = app(PaymentVoucherService::class);
        $voucher = $service->approve($this->voucher(), $this->treasurer);
        $service->release($voucher->fresh(), ['payment_method' => 'eft', 'payment_reference' => 'EFT-7781', 'paid_on' => '2027-05-10', 'signatory_one_id' => $one, 'signatory_two_id' => $two]);

        // Money received into the bank, already in the books.
        app(LedgerService::class)->post(['entry_date' => '2027-05-03', 'description' => 'Sponsorship', 'reference' => 'SP-1'], [
            ['account_id' => $this->bank->account_id, 'debit' => 10000],
            ['account_id' => Account::system('event_sponsorship')->id, 'credit' => 10000],
        ]);

        $csv = tempnam(sys_get_temp_dir(), 'stmt');
        file_put_contents($csv, "Date,Description,Reference,Debit,Credit,Balance\n"
            . "02/05/2027,Opening balance,,,,0.00\n"
            . "04/05/2027,Deposit Zambezi Lodge,SP-1,,\"10,000.00\",\"10,000.00\"\n"
            . "11/05/2027,Transfer to Zambezi Properties,EFT-7781,\"2,500.00\",,\"7,500.00\"\n"
            . "31/05/2027,Monthly service fee,,45.00,,\"7,455.00\"\n");

        $bankService = app(BankReconciliationService::class);
        $result = $bankService->importCsv($this->bank, $csv);
        $this->assertSame(3, $result['imported']);
        $this->assertSame(0, $bankService->importCsv($this->bank, $csv)['imported'], 're-importing must not duplicate');

        $this->assertSame(2, $bankService->autoMatch($this->bank));

        $fee = BankStatementLine::where('amount', -45)->firstOrFail();
        $bankService->book($fee, Account::system('bank_charges')->id, null, 'Bank service fee May');
        $this->assertSame(BankStatementLine::MATCHED, $fee->fresh()->status);

        $summary = $bankService->summary($this->bank, Carbon::parse('2027-05-31'));
        $this->assertEquals(7455, $summary['ledger_balance']);
        $this->assertEquals(7455, $summary['statement_balance']);
        $this->assertEquals(0, $summary['difference']);

        $this->actingAs($this->treasurer);
        Livewire::test(ReconcileBankAccount::class, ['record' => $this->bank->id])
            ->set('asAt', '2027-05-31')
            ->callAction('signOff', ['statement_balance' => 7455, 'notes' => 'May'])
            ->assertHasNoActionErrors();
        $this->assertEquals(0, $this->bank->reconciliations()->firstOrFail()->difference);
    }

    public function test_manual_match_from_the_reconcile_screen(): void
    {
        app(LedgerService::class)->post(['entry_date' => '2027-05-03', 'description' => 'Cash banked'], [
            ['account_id' => $this->bank->account_id, 'debit' => 300],
            ['account_id' => Account::system('cash')->id, 'credit' => 300],
        ]);
        $line = BankStatementLine::create(['bank_account_id' => $this->bank->id, 'transaction_date' => '2027-05-20', 'description' => 'Cash deposit',
            'amount' => 300, 'fingerprint' => 'x', 'status' => BankStatementLine::UNMATCHED]);
        $ledgerLine = app(BankReconciliationService::class)->unmatchedLedgerLines($this->bank)->first();

        $this->actingAs($this->treasurer);
        Livewire::test(ReconcileBankAccount::class, ['record' => $this->bank->id])
            ->call('selectStatement', $line->id)
            ->call('selectLedger', $ledgerLine->id)
            ->call('matchSelected');
        $this->assertSame($ledgerLine->id, $line->fresh()->journal_line_id);

        Livewire::test(ReconcileBankAccount::class, ['record' => $this->bank->id])->call('unmatch', $line->id);
        $this->assertSame(BankStatementLine::UNMATCHED, $line->fresh()->status);
    }
}
