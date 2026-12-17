<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\FinanceAuditLog;
use App\Models\JournalEntry;
use App\Models\StrategicPillar;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Budgets: prepare (draft) → Board approves → AGM approves. Revisions are new versions.
 * Reports compare the budget with posted actuals by account and cost centre.
 */
class BudgetService
{
    /** Strategic Plan target: share of income from non-membership sources by 2030. */
    public const NON_DUES_TARGET = 0.45;

    // ── Preparing ────────────────────────────────────────────────

    /**
     * Start a draft. $source: 'empty', 'budget:{id}' (copy lines) or 'actuals:{year}' (last year's actual
     * income and expenditure per account and cost centre). $uplift is a percentage applied to copied amounts.
     */
    public function create(int $year, string $name, string $source = 'empty', float $uplift = 0, ?User $by = null): Budget
    {
        return DB::transaction(function () use ($year, $name, $source, $uplift, $by) {
            $budget = Budget::create([
                'year' => $year,
                'version' => (int) Budget::where('year', $year)->max('version') + 1,
                'name' => $name,
                'status' => Budget::DRAFT,
                'created_by' => $by?->id ?? auth()->id(),
            ]);

            $factor = 1 + $uplift / 100;
            [$kind, $ref] = array_pad(explode(':', $source, 2), 2, null);

            if ($kind === 'budget' && ($from = Budget::find((int) $ref))) {
                foreach ($from->lines as $line) {
                    $budget->lines()->create([
                        'account_id' => $line->account_id, 'cost_centre_id' => $line->cost_centre_id,
                        'strategic_pillar_id' => $line->strategic_pillar_id, 'description' => $line->description,
                        'amount' => round((float) $line->amount * $factor, 2),
                        'monthly' => array_map(fn ($m) => round((float) $m * $factor, 2), $line->monthly ?? []),
                    ]);
                }
            } elseif ($kind === 'actuals' && $ref) {
                foreach ($this->actualsByAccountAndCentre(Carbon::create((int) $ref, 1, 1), Carbon::create((int) $ref, 12, 31)) as $row) {
                    if (abs($row['amount']) < 0.005) {
                        continue;
                    }
                    $budget->lines()->create([
                        'account_id' => $row['account_id'], 'cost_centre_id' => $row['cost_centre_id'],
                        'description' => "Based on {$ref} actual",
                        'amount' => round($row['amount'] * $factor, 2),
                        'monthly' => null,
                    ]);
                }
            }

            FinanceAuditLog::record('budget.created', "Drafted {$budget->label()} for {$year}", $budget);

            return $budget;
        });
    }

    /** Copy an approved budget into a new draft version to change it. */
    public function revise(Budget $budget, ?User $by = null): Budget
    {
        $revision = $this->create($budget->year, $budget->name, 'budget:' . $budget->id, 0, $by);
        $revision->update(['revision_of_id' => $budget->id, 'notes' => "Revision of version {$budget->version}."]);

        return $revision;
    }

    public function approveByBoard(Budget $budget, CarbonInterface|string $on, string $resolutionRef): Budget
    {
        if (! $budget->isDraft()) {
            throw ValidationException::withMessages(['budget' => 'Only a draft budget goes to the Board.']);
        }
        if (! $budget->lines()->exists()) {
            throw ValidationException::withMessages(['budget' => 'The budget has no lines.']);
        }

        return DB::transaction(function () use ($budget, $on, $resolutionRef) {
            // The new version replaces any earlier approved version of the same year.
            Budget::where('year', $budget->year)->whereKeyNot($budget->id)
                ->whereIn('status', [Budget::BOARD_APPROVED, Budget::AGM_APPROVED])
                ->update(['status' => Budget::SUPERSEDED]);

            $budget->update(['status' => Budget::BOARD_APPROVED, 'board_approved_on' => Carbon::parse($on)->toDateString(), 'board_resolution_ref' => $resolutionRef]);
            FinanceAuditLog::record('budget.board_approved', "Board approved {$budget->label()} ({$resolutionRef})", $budget);

            return $budget;
        });
    }

    public function approveByAgm(Budget $budget, CarbonInterface|string $on, string $minuteRef): Budget
    {
        if ($budget->status !== Budget::BOARD_APPROVED) {
            throw ValidationException::withMessages(['budget' => 'The Board approves the budget before the AGM does.']);
        }
        $budget->update(['status' => Budget::AGM_APPROVED, 'agm_approved_on' => Carbon::parse($on)->toDateString(), 'agm_minute_ref' => $minuteRef]);
        FinanceAuditLog::record('budget.agm_approved', "AGM approved {$budget->label()} ({$minuteRef})", $budget);

        return $budget;
    }

    // ── Totals ───────────────────────────────────────────────────

    /**
     * @return array{income: float, dues: float, non_dues: float, expense: float, surplus: float, non_dues_share: ?float}
     */
    public function totals(Budget $budget): array
    {
        $lines = $budget->lines()->with('account')->get();
        $income = $lines->filter(fn ($l) => $l->account?->type === 'income');
        $dues = (float) $income->filter(fn ($l) => $l->account->is_dues)->sum('amount');
        $all = (float) $income->sum('amount');
        $expense = (float) $lines->filter(fn ($l) => $l->account?->type === 'expense')->sum('amount');

        return [
            'income' => round($all, 2),
            'dues' => round($dues, 2),
            'non_dues' => round($all - $dues, 2),
            'expense' => round($expense, 2),
            'surplus' => round($all - $expense, 2),
            'non_dues_share' => $all > 0 ? round(($all - $dues) / $all, 4) : null,
        ];
    }

    // ── Budget vs actual ─────────────────────────────────────────

    /**
     * Income and expenditure per account for a year to the end of a month, against the budget.
     *
     * @return array{rows: array<int, array{account: Account, budget_ytd: float, actual_ytd: float, variance: float, budget_year: float, used: ?float}>, totals: array<string, array{budget_ytd: float, actual_ytd: float, variance: float, budget_year: float}>}
     */
    public function budgetVsActual(?Budget $budget, int $year, int $throughMonth = 12, ?int $costCentreId = null): array
    {
        $from = Carbon::create($year, 1, 1);
        $to = Carbon::create($year, max(1, min(12, $throughMonth)), 1)->endOfMonth();

        $budgetLines = $budget
            ? $budget->lines()->when($costCentreId, fn ($q) => $q->where('cost_centre_id', $costCentreId))->get()->groupBy('account_id')
            : collect();

        $actuals = collect($this->actualsByAccountAndCentre($from, $to, $costCentreId))
            ->groupBy('account_id')->map(fn ($rows) => round($rows->sum('amount'), 2));

        $ids = $budgetLines->keys()->merge($actuals->keys())->unique();
        $accounts = Account::whereIn('id', $ids)->whereIn('type', ['income', 'expense'])->orderBy('code')->get();

        $rows = [];
        $totals = [];
        foreach ($accounts as $account) {
            $lines = $budgetLines->get($account->id, collect());
            $budgetYtd = round($lines->sum(fn (BudgetLine $l) => $l->toMonth($throughMonth)), 2);
            $budgetYear = round((float) $lines->sum('amount'), 2);
            $actual = (float) $actuals->get($account->id, 0);
            // Favourable variance is positive: more income, or less spending, than budgeted.
            $variance = round($account->type === 'income' ? $actual - $budgetYtd : $budgetYtd - $actual, 2);

            $rows[] = [
                'account' => $account,
                'budget_ytd' => $budgetYtd,
                'actual_ytd' => $actual,
                'variance' => $variance,
                'budget_year' => $budgetYear,
                'used' => $budgetYear > 0 ? round($actual / $budgetYear, 4) : null,
            ];

            foreach (['budget_ytd' => $budgetYtd, 'actual_ytd' => $actual, 'variance' => $variance, 'budget_year' => $budgetYear] as $k => $v) {
                $totals[$account->type][$k] = round(($totals[$account->type][$k] ?? 0) + $v, 2);
            }
        }

        return ['rows' => $rows, 'totals' => $totals, 'from' => $from, 'to' => $to];
    }

    /**
     * Net income (credit − debit) and expenditure (debit − credit) per account and cost centre from posted entries.
     *
     * @return array<int, array{account_id: int, cost_centre_id: ?int, amount: float}>
     */
    public function actualsByAccountAndCentre(CarbonInterface $from, CarbonInterface $to, ?int $costCentreId = null): array
    {
        return DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED])
            ->whereIn('accounts.type', ['income', 'expense'])
            ->where('journal_entries.entry_date', '>=', $from->toDateString())
            ->where('journal_entries.entry_date', '<', $to->copy()->addDay()->toDateString())
            ->when($costCentreId, fn ($q) => $q->where('journal_lines.cost_centre_id', $costCentreId))
            ->groupBy('journal_lines.account_id', 'journal_lines.cost_centre_id', 'accounts.type')
            ->selectRaw('journal_lines.account_id, journal_lines.cost_centre_id, accounts.type, SUM(journal_lines.debit) as dr, SUM(journal_lines.credit) as cr')
            ->get()
            ->map(fn ($r) => [
                'account_id' => (int) $r->account_id,
                'cost_centre_id' => $r->cost_centre_id ? (int) $r->cost_centre_id : null,
                'amount' => round($r->type === 'income' ? (float) $r->cr - (float) $r->dr : (float) $r->dr - (float) $r->cr, 2),
            ])
            ->all();
    }

    // ── Multi-year view (Strategic Plan 2027–2030) ───────────────

    /**
     * Per year: the current budget's totals, the actuals so far, and spending budgeted per strategic pillar.
     *
     * @return array<int, array{year: int, budget: ?Budget, planned: ?array, actual: array, pillars: array<int, float>}>
     */
    public function multiYear(int $fromYear, int $toYear): array
    {
        $years = [];
        for ($year = $fromYear; $year <= $toYear; $year++) {
            $budget = Budget::currentFor($year);

            $actual = ['income' => 0.0, 'dues' => 0.0, 'non_dues' => 0.0, 'expense' => 0.0];
            if (Carbon::create($year, 1, 1)->lte(now())) {
                $accounts = Account::whereIn('type', ['income', 'expense'])->get()->keyBy('id');
                foreach ($this->actualsByAccountAndCentre(Carbon::create($year, 1, 1), Carbon::create($year, 12, 31)) as $row) {
                    $account = $accounts->get($row['account_id']);
                    if ($account?->type === 'income') {
                        $actual['income'] += $row['amount'];
                        $actual[$account->is_dues ? 'dues' : 'non_dues'] += $row['amount'];
                    } elseif ($account) {
                        $actual['expense'] += $row['amount'];
                    }
                }
            }
            $actual = array_map(fn ($v) => round($v, 2), $actual);
            $actual['surplus'] = round($actual['income'] - $actual['expense'], 2);
            $actual['non_dues_share'] = $actual['income'] > 0 ? round($actual['non_dues'] / $actual['income'], 4) : null;

            $pillars = $budget
                ? $budget->lines()->whereNotNull('strategic_pillar_id')->whereHas('account', fn ($q) => $q->where('type', 'expense'))
                    ->get()->groupBy('strategic_pillar_id')->map(fn ($g) => round((float) $g->sum('amount'), 2))->all()
                : [];

            $years[$year] = [
                'year' => $year,
                'budget' => $budget,
                'planned' => $budget ? $this->totals($budget) : null,
                'actual' => $actual,
                'pillars' => $pillars,
            ];
        }

        return $years;
    }

    /** id => title of pillars used for budget lines. */
    public static function pillarOptions(): array
    {
        return StrategicPillar::orderBy('sort')->get()
            ->mapWithKeys(fn ($p) => [$p->id => ($p->number ? "Pillar {$p->number}: " : '') . $p->title])->all();
    }
}
