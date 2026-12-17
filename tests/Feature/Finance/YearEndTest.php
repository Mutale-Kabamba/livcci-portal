<?php

namespace Tests\Feature\Finance;

use App\Filament\Pages\FinancialStatements;
use App\Filament\Pages\TrialBalance;
use App\Filament\Resources\FinancialYears\Pages\ManageFinancialYears;
use App\Filament\Resources\TreasurerReports\Pages\CreateTreasurerReport;
use App\Filament\Resources\TreasurerReports\Pages\ViewTreasurerReport;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\TreasurerReport;
use App\Models\User;
use App\Services\Finance\FinancialStatementsService;
use App\Services\Finance\FixedAssetService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\TreasurerDashboardService;
use App\Services\Finance\YearEndService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class YearEndTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2028-02-10 10:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
        $this->bank = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'bank'))->firstOrFail();
        $this->books();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function entry(string $date, int|string $debit, int|string $credit, float $amount, bool $draft = false): JournalEntry
    {
        $id = fn ($a) => is_int($a) ? $this->bank->account_id : (ctype_digit($a) ? Account::where('code', $a)->value('id') : Account::system($a)->id);
        $method = $draft ? 'createDraft' : 'post';

        return app(LedgerService::class)->{$method}(['entry_date' => $date, 'description' => "Test {$date}"], [
            ['account_id' => $id($debit), 'debit' => $amount],
            ['account_id' => $id($credit), 'credit' => $amount],
        ]);
    }

    /** FY 2026: opening funds 10,000 and 3,000 of subscriptions. FY 2027: income 9,000, costs 5,700. */
    private function books(): void
    {
        $this->entry('2026-01-01', 0, 'opening_balance', 10000);
        $this->entry('2026-06-01', 0, 'subscription_income', 3000);
        $this->entry('2027-02-01', 0, 'subscription_income', 6000);
        $this->entry('2027-05-01', 0, 'event_income', 2000);
        $this->entry('2027-07-01', 0, 'bds_income', 1000);
        $this->entry('2027-03-31', '5100', 0, 4000);
        $this->entry('2027-11-30', '5200', 'payables', 500);
        app(FixedAssetService::class)->register(['name' => 'Laptop', 'category' => 'computers', 'acquired_on' => '2027-01-01', 'cost' => 3600,
            'acquisition_source' => 'bank', 'bank_account_id' => $this->bank->id]);
        app(FixedAssetService::class)->run('2027-12-31');
    }

    public function test_income_and_expenditure_and_balance_sheet_with_comparatives(): void
    {
        $fy = FinancialYear::where('year', 2027)->firstOrFail();
        $service = app(FinancialStatementsService::class);

        $ie = $service->incomeAndExpenditure($fy);
        $this->assertSame('2027-12-31', $ie['to']->toDateString());
        $this->assertEquals(['current' => 9000, 'prior' => 3000], $ie['totals']['income']);
        $this->assertEquals(['current' => 5700, 'prior' => 0], $ie['totals']['expense']);
        $this->assertEquals(['current' => 3300, 'prior' => 3000], $ie['totals']['surplus']);
        $this->assertSame(['Membership income', 'Events', 'Business development services'], array_column($ie['income'], 'label'));

        $bs = $service->balanceSheet($fy);
        $this->assertTrue($bs['balanced']);
        $this->assertEquals(['current' => 2400, 'prior' => 0], ['current' => $bs['non_current']['current'], 'prior' => $bs['non_current']['prior']]);
        $this->assertEquals(14400, $bs['current_assets']['current']);
        $this->assertEquals(500, $bs['liabilities']['current']);
        $this->assertEquals(['current' => 16300, 'prior' => 13000], $bs['net_assets']);
        $funds = collect($bs['funds']['lines'])->pluck('current', 'label');
        $this->assertEquals(10000, $funds['Opening balance equity']);
        $this->assertEquals(3000, $funds['Accumulated surplus brought forward']);
        $this->assertEquals(3300, $funds['Surplus / (deficit) for the year']);

        $this->assertNotEmpty($service->rows($fy));
    }

    public function test_year_end_close_locks_the_year_and_the_audit_cannot_be_undone(): void
    {
        $fy = FinancialYear::where('year', 2027)->firstOrFail();
        $years = app(YearEndService::class);
        $draft = $this->entry('2027-12-20', '5200', 0, 100, draft: true);

        $checks = collect($years->checklist($fy))->keyBy('label');
        $this->assertFalse($checks['No draft journal entries']['ok']);
        $this->assertTrue($checks['Trial balance balances']['ok']);
        $this->assertTrue($checks['Depreciation charged to 31 Dec 2027']['ok']);
        $this->assertFalse($checks['FY 2026 closed']['ok']);

        try {
            $years->close($fy);
            $this->fail('Closed with a draft entry.');
        } catch (ValidationException) {
        }

        $draft->lines()->delete();
        $draft->delete();
        $years->close($fy, $this->treasurer);
        $fy->refresh();
        $this->assertSame(FinancialYear::CLOSED, $fy->status);
        $this->assertEquals(3300, $fy->closing_snapshot['surplus']);
        $this->assertSame([], app(FinancialStatementsService::class)->changesSinceClosing($fy));

        try {
            $this->entry('2027-12-30', '5200', 0, 50);
            $this->fail('Posted into a closed year.');
        } catch (ValidationException) {
        }

        try {
            $years->markAudited($fy, ['auditor_name' => 'Grant Thornton Zambia', 'audit_opinion' => 'unmodified', 'audit_signed_on' => '2028-03-15']);
            $this->fail('Audited without a report.');
        } catch (ValidationException) {
        }
        $years->markAudited($fy, ['auditor_name' => 'Grant Thornton Zambia', 'audit_opinion' => 'unmodified', 'audit_signed_on' => '2028-03-15', 'audit_report_path' => 'finance/audit/r.pdf']);
        $this->assertSame(FinancialYear::AUDITED, $fy->fresh()->status);

        $this->expectException(RuntimeException::class);
        $fy->fresh()->update(['status' => FinancialYear::OPEN]);
    }

    public function test_agm_figures_and_dashboard(): void
    {
        $fy = FinancialYear::where('year', 2027)->firstOrFail();
        $f = app(YearEndService::class)->agmFigures($fy);
        $this->assertEquals(['current' => 14400, 'prior' => 13000], $f['cash']);
        $this->assertEquals(6000, $f['streams'][2027]['dues']);
        $this->assertEquals(round(3000 / 9000, 4), $f['streams'][2027]['share']);
        $this->assertEquals(2400, $f['assets']['register_nbv']);
        $this->assertNull($f['audit']);

        $d = app(TreasurerDashboardService::class)->build();
        $this->assertEquals(14400, $d['cash_total']);
        $this->assertEquals(500, $d['position']['payables']);
        $this->assertCount(2, $d['months']);
        $texts = collect($d['alerts'])->pluck('text');
        $this->assertContains('No approved budget for 2028', $texts->all());
        $this->assertTrue($texts->contains(fn ($t) => str_contains($t, 'Bank: current account not reconciled')));
    }

    public function test_year_end_screens(): void
    {
        Storage::fake('local');
        $this->actingAs($this->treasurer);
        $fy = FinancialYear::where('year', 2027)->firstOrFail();

        Livewire::test(FinancialStatements::class)->assertSet('year', 2027)
            ->callAction('pdf')->assertFileDownloaded('financial-statements-2027.pdf');
        Livewire::test(FinancialStatements::class)->callAction('csv')->assertFileDownloaded('financial-statements-2027.csv');
        Livewire::test(TrialBalance::class, ['year' => 2027])->callAction('pdf')->assertFileDownloaded('trial-balance-2027-12-31.pdf');
        Livewire::test(TrialBalance::class, ['year' => 2027])->callAction('csv')->assertFileDownloaded('trial-balance-2027-12-31.csv');

        Livewire::test(ManageFinancialYears::class)->callTableAction('close', $fy)->assertNotified();
        $this->assertSame(FinancialYear::CLOSED, $fy->fresh()->status);
        // Livewire's fake uploads lose their MIME type on this platform, so the report is placed as an already-stored file.
        Storage::disk('local')->put('finance/audit/report.pdf', '%PDF-1.4');
        Livewire::test(ManageFinancialYears::class)->callTableAction('audited', $fy, [
            'auditor_name' => 'Grant Thornton Zambia', 'audit_opinion' => 'qualified', 'audit_signed_on' => '2028-03-15',
            'audit_report_path' => ['report' => 'finance/audit/report.pdf'],
        ])->assertHasNoTableActionErrors();
        $this->assertSame(FinancialYear::AUDITED, $fy->fresh()->status);
        Livewire::test(ManageFinancialYears::class)->callTableAction('auditReport', $fy)->assertFileDownloaded('auditors-report-2027.pdf');

        Livewire::test(CreateTreasurerReport::class)
            ->fillForm(['financial_year_id' => $fy->id, 'presented_on' => '2028-04-20', 'status' => 'draft',
                'introduction' => "It is my pleasure to present the accounts.\n\nThe Chamber grew.", 'recommendations' => 'Adopt the audited accounts.'])
            ->call('create')->assertHasNoFormErrors();
        $report = TreasurerReport::firstOrFail();
        Livewire::test(ViewTreasurerReport::class, ['record' => $report->id])->callAction('pdf')->assertFileDownloaded('treasurers-report-2027.pdf');

        foreach (['/admin/finance/dashboard', '/admin/finance/statements?year=2027', '/admin/finance/statements?year=2028', '/admin/financial-years',
            '/admin/treasurer-reports', '/admin/treasurer-reports/create', "/admin/treasurer-reports/{$report->id}", "/admin/treasurer-reports/{$report->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/finance/statements?year=2027')->assertSee('Grant Thornton Zambia');
    }
}
