<?php

namespace Tests\Feature\Finance;

use App\Filament\Resources\Grants\Pages\ViewGrant;
use App\Filament\Resources\SalesInvoices\Pages\CreateSalesInvoice;
use App\Filament\Resources\SalesInvoices\Pages\ListSalesInvoices;
use App\Filament\Resources\SalesInvoices\Pages\ViewSalesInvoice;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Budget;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\CostCentre;
use App\Models\Customer;
use App\Models\EventOrder;
use App\Models\Grant;
use App\Models\SalesInvoice;
use App\Models\Service;
use App\Models\User;
use App\Services\Finance\BudgetService;
use App\Services\Finance\GrantService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\RevenueReportService;
use App\Services\Finance\SalesInvoiceService;
use App\Services\Finance\TrialBalanceService;
use App\Models\FinancialYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class RevenueTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-08-05 10:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
        $this->bank = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'bank'))->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function balance(string $key, ?int $centre = null): float
    {
        return app(LedgerService::class)->balance(Account::system($key));
    }

    private function proposalWriting(): Service
    {
        return Service::create(['name' => 'Proposal writing', 'category' => 'bds', 'price' => 2500, 'member_price' => 1800,
            'account_id' => Account::system('bds_income')->id, 'cost_centre_id' => CostCentre::byCode('BDS')->id]);
    }

    public function test_bds_invoice_issue_part_payment_and_full_payment(): void
    {
        $service = $this->proposalWriting();
        $customer = Customer::create(['name' => 'Victoria Falls Tours']);
        $invoices = app(SalesInvoiceService::class);

        $invoice = $invoices->saveDraft(['customer_id' => $customer->id, 'issue_date' => now()], [['service_id' => $service->id, 'quantity' => 2]]);
        $this->assertSame('SI-2027-00001', $invoice->number);
        $this->assertEquals(5000, (float) $invoice->total, 'non-members pay the full price');
        $this->assertEquals(0, $this->balance('bds_income'), 'drafts are not in the books');

        $invoices->issue($invoice);
        $this->assertEquals(5000, $this->balance('bds_income'));
        $this->assertEquals(5000, $this->balance('other_receivables'));

        try {
            $invoices->receive($invoice->fresh(), ['amount' => 6000, 'received_on' => now(), 'method' => 'cash', 'bank_account_id' => $this->bank->id]);
            $this->fail('Overpayment accepted.');
        } catch (ValidationException) {
        }

        $invoices->receive($invoice->fresh(), ['amount' => 2000, 'received_on' => now(), 'method' => 'bank_transfer', 'bank_account_id' => $this->bank->id]);
        $this->assertSame(SalesInvoice::PART_PAID, $invoice->fresh()->status);
        $receipt = $invoices->receive($invoice->fresh(), ['amount' => 3000, 'received_on' => now(), 'method' => 'bank_transfer', 'bank_account_id' => $this->bank->id]);
        $this->assertSame('SR-2027-00002', $receipt->number);
        $this->assertSame(SalesInvoice::PAID, $invoice->fresh()->status);
        $this->assertEquals(0, $this->balance('other_receivables'));
        $this->assertEquals(5000, app(LedgerService::class)->balance($this->bank->account));

        try {
            $invoices->void($invoice->fresh(), 'Mistake');
            $this->fail('A paid invoice was voided.');
        } catch (ValidationException) {
        }
    }

    public function test_members_in_good_standing_get_member_prices_and_voiding_reverses(): void
    {
        $service = $this->proposalWriting();
        $profile = BusinessProfile::factory()->create(['standing' => BusinessProfile::STANDING_GOOD]);
        $customer = Customer::forProfile($profile);
        $invoices = app(SalesInvoiceService::class);

        $invoice = $invoices->issue($invoices->saveDraft(['customer_id' => $customer->id], [['service_id' => $service->id, 'quantity' => 1]]));
        $this->assertEquals(1800, (float) $invoice->total);

        $invoices->void($invoice->fresh(), 'Duplicate');
        $this->assertSame(SalesInvoice::VOID, $invoice->fresh()->status);
        $this->assertEquals(0, $this->balance('bds_income'));
    }

    public function test_restricted_grant_funds_spending_admin_fee_and_income_recognition(): void
    {
        $grant = Grant::create(['title' => 'Women in Tourism SME Programme', 'donor' => 'EU Delegation', 'status' => 'awarded',
            'amount' => 100000, 'is_restricted' => true, 'admin_fee_rate' => 10]);
        $this->assertNotNull($grant->cost_centre_id);
        $grant->budgetLines()->create(['account_id' => Account::where('code', '5950')->value('id'), 'description' => 'Training workshops', 'amount' => 60000]);

        $service = app(GrantService::class);
        $service->recordFunds($grant, now(), 50000, $this->bank, 'EU-TR-1');
        $this->assertSame('active', $grant->fresh()->status);
        $this->assertEquals(50000, $this->balance('grant_funds'));
        $this->assertEquals(0, $this->balance('grant_income'), 'restricted funds are not income on receipt');

        // Workshop costs paid on the grant's cost centre.
        app(LedgerService::class)->post(['entry_date' => now(), 'description' => 'Workshop venue and materials'], [
            ['account_id' => Account::where('code', '5950')->value('id'), 'cost_centre_id' => $grant->cost_centre_id, 'debit' => 20000],
            ['account_id' => $this->bank->account_id, 'credit' => 20000],
        ]);

        $result = $service->recognise($grant->fresh());
        $this->assertEquals(2000, $result['admin_fee']);
        $this->assertEquals(22000, $result['recognised']);
        $this->assertEquals(2000, $this->balance('grant_admin_fee'));
        $this->assertEquals(22000, $this->balance('grant_income'));
        $this->assertEquals(28000, $this->balance('grant_funds'));

        $again = $service->recognise($grant->fresh());
        $this->assertSame(['admin_fee' => 0.0, 'recognised' => 0.0], $again, 'running it twice posts nothing new');

        $s = $service->summary($grant->fresh());
        $this->assertEquals(50000, $s['received']);
        $this->assertEquals(20000, $s['direct_costs']);
        $this->assertEquals(28000, $s['funds_left']);

        $report = $service->budgetReport($grant->fresh());
        $this->assertEquals(60000, $report[0]['budget']);
        $this->assertEquals(22000, $report[0]['spent'], 'admin fee is charged to the project expense line');

        $tb = app(TrialBalanceService::class)->build(FinancialYear::forDate(now()));
        $this->assertTrue($tb['balanced']);
    }

    public function test_event_pnl_with_tickets_sponsorship_costs_and_budget(): void
    {
        $event = ChamberEvent::create(['title' => 'Livingstone District Business EXPO', 'type' => 'Expo', 'event_date' => '2027-09-20', 'description' => 'Expo']);
        $centre = CostCentre::forEvent($event);

        $order = EventOrder::create(['reference' => EventOrder::newReference(), 'chamber_event_id' => $event->id, 'buyer_name' => 'A', 'buyer_email' => 'a@example.com', 'total' => 300, 'status' => EventOrder::STATUS_PENDING]);
        $order->update(['status' => EventOrder::STATUS_PAID, 'payment_method' => 'cash', 'paid_at' => now()]);

        $sponsor = Customer::create(['name' => 'Zanaco']);
        $invoices = app(SalesInvoiceService::class);
        $invoices->issue($invoices->saveDraft(['customer_id' => $sponsor->id, 'chamber_event_id' => $event->id],
            [['description' => 'Gold sponsorship', 'quantity' => 1, 'unit_price' => 20000, 'account_id' => Account::system('event_sponsorship')->id]]));

        app(LedgerService::class)->post(['entry_date' => now(), 'description' => 'Tent hire'], [
            ['account_id' => Account::where('code', '5500')->value('id'), 'cost_centre_id' => $centre->id, 'debit' => 8000],
            ['account_id' => $this->bank->account_id, 'credit' => 8000],
        ]);

        $budget = app(BudgetService::class)->create(2027, 'Budget 2027');
        $budget->lines()->create(['account_id' => Account::system('event_sponsorship')->id, 'cost_centre_id' => $centre->id, 'amount' => 25000]);
        $budget->lines()->create(['account_id' => Account::where('code', '5500')->value('id'), 'cost_centre_id' => $centre->id, 'amount' => 10000]);

        $pnl = app(RevenueReportService::class)->eventPnl($event);
        $this->assertEquals(20300, $pnl['income']['actual']);
        $this->assertEquals(8000, $pnl['expense']['actual']);
        $this->assertEquals(12300, $pnl['surplus']['actual']);
        $this->assertEquals(15000, $pnl['surplus']['budget']);
        $this->assertEquals(20000, $pnl['sponsorship_due']);
        $this->assertSame(1, $pnl['tickets']['paid_orders']);
    }

    public function test_non_dues_tracker_by_stream_and_target(): void
    {
        $ledger = app(LedgerService::class);
        foreach ([['subscription_income', 6000], ['event_income', 2000], ['bds_income', 1000], ['grant_income', 1000]] as [$key, $amount]) {
            $ledger->post(['entry_date' => now(), 'description' => $key], [
                ['account_id' => $this->bank->account_id, 'debit' => $amount],
                ['account_id' => Account::system($key)->id, 'credit' => $amount],
            ]);
        }

        $row = app(RevenueReportService::class)->nonDuesTracker(2027, 2027)[2027];
        $this->assertEquals(6000, $row['dues']);
        $this->assertEquals(['events' => 2000, 'bds' => 1000, 'grants' => 1000, 'other' => 0], $row['streams']);
        $this->assertEquals(0.4, $row['share']);
        $this->assertEquals(0.30, $row['target']);
    }

    public function test_revenue_screens(): void
    {
        $service = $this->proposalWriting();
        $customer = Customer::create(['name' => 'Victoria Falls Tours']);
        $grant = Grant::create(['title' => 'SME Digital Skills', 'donor' => 'GIZ', 'status' => 'awarded', 'amount' => 40000]);
        $event = ChamberEvent::create(['title' => 'Gala Dinner', 'type' => 'Gala', 'event_date' => '2027-11-20', 'description' => 'Gala']);
        $this->actingAs($this->treasurer);

        Livewire::test(CreateSalesInvoice::class)
            ->fillForm(['customer_id' => $customer->id, 'issue_date' => '2027-08-05', 'due_date' => '2027-09-04',
                'lines' => [['service_id' => $service->id, 'description' => 'Proposal writing', 'quantity' => 1, 'unit_price' => 2500, 'account_id' => $service->account_id, 'cost_centre_id' => null]]])
            ->call('create')
            ->assertHasNoFormErrors();
        $invoice = SalesInvoice::firstOrFail();

        Livewire::test(ListSalesInvoices::class)->callTableAction('issue', $invoice);
        Livewire::test(ListSalesInvoices::class)->callTableAction('receive', $invoice, ['amount' => 2500, 'received_on' => '2027-08-06', 'method' => 'cash', 'bank_account_id' => $this->bank->id]);
        $this->assertSame(SalesInvoice::PAID, $invoice->fresh()->status);
        Livewire::test(ViewSalesInvoice::class, ['record' => $invoice->id])->callAction('pdf')->assertFileDownloaded('SI-2027-00001.pdf');

        Livewire::test(ViewGrant::class, ['record' => $grant->id])
            ->callAction('funds', ['amount' => 10000, 'on' => '2027-08-05', 'bank_account_id' => $this->bank->id, 'reference' => 'GIZ-1'])
            ->assertHasNoActionErrors();
        $this->assertEquals(10000, app(GrantService::class)->summary($grant)['received']);
        Livewire::test(ViewGrant::class, ['record' => $grant->id])->callAction('report')->assertFileDownloaded("grant-report-{$grant->id}.pdf");

        foreach (['/admin/sales-invoices', '/admin/sales-invoices/create', "/admin/sales-invoices/{$invoice->id}", '/admin/customers', '/admin/services',
            '/admin/grants', '/admin/grants/create', "/admin/grants/{$grant->id}", "/admin/grants/{$grant->id}/edit",
            '/admin/finance/event-pnl', "/admin/finance/event-pnl?event={$event->id}", '/admin/finance/non-dues-tracker'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
