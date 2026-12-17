<?php

namespace Tests\Feature\Finance;

use App\Filament\Resources\Budgets\Pages\CreateBudget;
use App\Filament\Resources\Budgets\Pages\ViewBudget;
use App\Filament\Resources\Budgets\RelationManagers\LinesRelationManager;
use App\Models\Account;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\CostCentre;
use App\Models\StrategicPillar;
use App\Models\User;
use App\Services\Finance\BudgetService;
use App\Services\Finance\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-06-20 10:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $code): int
    {
        return Account::where('code', $code)->value('id');
    }

    private function budget2027(): Budget
    {
        $budget = app(BudgetService::class)->create(2027, 'Annual operating budget 2027', by: $this->treasurer);
        $budget->lines()->create(['account_id' => Account::system('subscription_income')->id, 'cost_centre_id' => CostCentre::byCode('MEM')->id, 'amount' => 120000]);
        $budget->lines()->create(['account_id' => Account::system('event_income')->id, 'cost_centre_id' => CostCentre::byCode('EVT')->id, 'amount' => 60000]);
        $budget->lines()->create(['account_id' => Account::system('bds_income')->id, 'amount' => 40000]);
        $budget->lines()->create(['account_id' => $this->account('5100'), 'cost_centre_id' => CostCentre::byCode('ADM')->id, 'amount' => 36000]);

        return $budget;
    }

    public function test_lines_spread_evenly_unless_months_are_given(): void
    {
        $budget = app(BudgetService::class)->create(2027, 'B');
        $even = $budget->lines()->create(['account_id' => $this->account('5100'), 'amount' => 1000]);
        $this->assertCount(12, $even->monthly);
        $this->assertEquals(1000, round(array_sum($even->monthly), 2));
        $this->assertEquals(1000, (float) $even->amount);
        $this->assertEquals(83.33, $even->monthly[0]);
        $this->assertEquals(83.37, $even->monthly[11]);

        $seasonal = $budget->lines()->create(['account_id' => Account::system('event_income')->id, 'amount' => 0,
            'monthly' => [0, 0, 0, 0, 0, 0, 0, 0, 50000, 0, 0, 10000]]);
        $this->assertEquals(60000, (float) $seasonal->amount);
        $this->assertEquals(0, $seasonal->toMonth(6));
    }

    public function test_board_then_agm_approval_locks_the_budget_and_revisions_supersede(): void
    {
        $budget = $this->budget2027();
        $service = app(BudgetService::class);

        try {
            $service->approveByAgm($budget, now(), 'AGM/1');
            $this->fail('The AGM approved before the Board.');
        } catch (ValidationException) {
        }

        $service->approveByBoard($budget, '2027-01-15', 'BR/2027/01');
        $service->approveByAgm($budget->fresh(), '2027-03-28', 'AGM/2027/5');
        $this->assertSame(Budget::AGM_APPROVED, $budget->fresh()->status);

        try {
            $budget->lines()->first()->update(['amount' => 1]);
            $this->fail('An approved budget was edited.');
        } catch (RuntimeException) {
        }

        $revision = $service->revise($budget->fresh());
        $this->assertSame(2, $revision->version);
        $this->assertSame(Budget::DRAFT, $revision->status);
        $this->assertCount(4, $revision->lines);
        $this->assertSame($budget->id, Budget::currentFor(2027)->id, 'a draft revision does not replace the approved budget');

        $service->approveByBoard($revision, '2027-07-01', 'BR/2027/09');
        $this->assertSame(Budget::SUPERSEDED, $budget->fresh()->status);
        $this->assertSame($revision->id, Budget::currentFor(2027)->id);
    }

    public function test_totals_show_the_non_dues_share(): void
    {
        $t = app(BudgetService::class)->totals($this->budget2027());

        $this->assertEquals(220000, $t['income']);
        $this->assertEquals(120000, $t['dues']);
        $this->assertEquals(100000, $t['non_dues']);
        $this->assertEquals(36000, $t['expense']);
        $this->assertEqualsWithDelta(0.4545, $t['non_dues_share'], 0.0001);
    }

    public function test_budget_vs_actual_to_date(): void
    {
        $budget = $this->budget2027();
        $ledger = app(LedgerService::class);
        $ledger->post(['entry_date' => '2027-02-10', 'description' => 'Rent'], [
            ['account_id' => $this->account('5100'), 'cost_centre_id' => CostCentre::byCode('ADM')->id, 'debit' => 20000],
            ['account_id' => Account::system('bank')->id, 'credit' => 20000],
        ]);
        $ledger->post(['entry_date' => '2027-07-10', 'description' => 'Rent July (outside the period)'], [
            ['account_id' => $this->account('5100'), 'debit' => 5000],
            ['account_id' => Account::system('bank')->id, 'credit' => 5000],
        ]);

        $report = app(BudgetService::class)->budgetVsActual($budget, 2027, 6);
        $rent = collect($report['rows'])->first(fn ($r) => $r['account']->code === '5100');

        $this->assertEquals(18000, $rent['budget_ytd']);
        $this->assertEquals(20000, $rent['actual_ytd']);
        $this->assertEquals(-2000, $rent['variance'], 'overspending is an unfavourable (negative) variance');
        $this->assertEquals(36000, $rent['budget_year']);

        $events = app(BudgetService::class)->budgetVsActual($budget, 2027, 6, CostCentre::byCode('EVT')->id);
        $this->assertSame(['4100'], collect($events['rows'])->map(fn ($r) => $r['account']->code)->all());
    }

    public function test_new_budget_from_last_years_actuals_with_uplift(): void
    {
        app(LedgerService::class)->post(['entry_date' => '2026-05-01', 'description' => 'Rent 2026'], [
            ['account_id' => $this->account('5100'), 'cost_centre_id' => CostCentre::byCode('ADM')->id, 'debit' => 30000],
            ['account_id' => Account::system('bank')->id, 'credit' => 30000],
        ]);

        $budget = app(BudgetService::class)->create(2027, 'From actuals', 'actuals:2026', 10);

        $line = $budget->lines()->firstOrFail();
        $this->assertEquals(33000, (float) $line->amount);
        $this->assertSame(CostCentre::byCode('ADM')->id, $line->cost_centre_id);
    }

    public function test_budget_screens(): void
    {
        $pillar = StrategicPillar::create(['number' => 1, 'slug' => 'advocacy', 'title' => 'Advocacy', 'objective' => 'Policy']);
        $this->actingAs($this->treasurer);

        Livewire::test(CreateBudget::class)
            ->fillForm(['year' => 2028, 'name' => 'Annual operating budget 2028', 'source' => 'empty'])
            ->call('create')
            ->assertHasNoFormErrors();
        $budget = Budget::where('year', 2028)->firstOrFail();

        Livewire::test(LinesRelationManager::class, ['ownerRecord' => $budget, 'pageClass' => ViewBudget::class])
            ->callTableAction('create', data: ['account_id' => $this->account('5100'), 'strategic_pillar_id' => $pillar->id, 'amount' => 12000, 'even' => true])
            ->assertHasNoTableActionErrors();
        $this->assertEquals(1000, $budget->lines()->first()->monthly[0]);

        Livewire::test(ViewBudget::class, ['record' => $budget->id])
            ->callAction('boardApprove', ['on' => '2028-01-10', 'ref' => 'BR/2028/1'])
            ->assertHasNoActionErrors();
        $this->assertSame(Budget::BOARD_APPROVED, $budget->fresh()->status);

        foreach (['/admin/budgets', '/admin/budgets/create', "/admin/budgets/{$budget->id}",
            '/admin/finance/budget-vs-actual', "/admin/finance/budget-vs-actual?year=2028&budget={$budget->id}&month=3",
            '/admin/finance/multi-year-budget'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/finance/multi-year-budget')->assertSee('Pillar 1: Advocacy')->assertSee('12,000');
    }
}
