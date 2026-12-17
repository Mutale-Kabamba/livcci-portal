<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Income & Expenditure statement and Balance Sheet (statement of financial position), each with the
 * previous year beside it. No closing entries are posted: earlier years' surplus is carried into the
 * accumulated fund when the balance sheet is drawn up, as the trial balance does.
 */
class FinancialStatementsService
{
    public const INCOME_GROUPS = [
        'dues' => 'Membership income',
        'events' => 'Events',
        'bds' => 'Business development services',
        'grants' => 'Grants',
        'other' => 'Other income',
        'disposal' => 'Gain / (loss) on disposal of assets',
    ];

    public const EXPENSE_GROUPS = [
        'staff' => 'Staff costs',
        'premises' => 'Premises',
        'admin' => 'Administration',
        'events' => 'Event costs',
        'grants' => 'Grant project costs',
        'governance' => 'Governance & audit',
        'finance' => 'Finance costs',
        'depreciation' => 'Depreciation',
        'other' => 'Other expenditure',
    ];

    /** The date a year's statements are drawn up to: year end, or today for the year in progress. */
    public function reportDate(FinancialYear $year): Carbon
    {
        return Carbon::parse($year->ends_on)->min(now()->startOfDay())->max(Carbon::parse($year->starts_on));
    }

    public function incomeAndExpenditure(FinancialYear $year, ?CarbonInterface $to = null): array
    {
        $to = Carbon::parse($to ?? $this->reportDate($year));
        $from = Carbon::parse($year->starts_on);
        $current = $this->movements($from, $to);
        $prior = $this->movements($from->copy()->subYear(), $to->copy()->subYear()->min(Carbon::parse($year->starts_on)->subDay()));
        $accounts = Account::whereIn('type', ['income', 'expense'])->orderBy('code')->get();

        $sections = [];
        foreach (['income' => self::INCOME_GROUPS, 'expense' => self::EXPENSE_GROUPS] as $type => $groups) {
            $sign = $type === 'income' ? -1 : 1; // income is a credit balance
            $byGroup = [];
            foreach ($accounts->where('type', $type) as $account) {
                $cur = round($sign * ($current[$account->id] ?? 0), 2);
                $pri = round($sign * ($prior[$account->id] ?? 0), 2);
                if ($cur == 0.0 && $pri == 0.0) {
                    continue;
                }
                $group = $type === 'income' && $account->is_dues ? 'dues' : (array_key_exists($account->subtype, $groups) ? $account->subtype : 'other');
                $byGroup[$group][] = ['label' => $account->name, 'code' => $account->code, 'current' => $cur, 'prior' => $pri];
            }
            $sections[$type] = collect($groups)->filter(fn ($l, $k) => isset($byGroup[$k]))->map(fn ($label, $key) => [
                'label' => $label,
                'lines' => $byGroup[$key],
                'current' => round(array_sum(array_column($byGroup[$key], 'current')), 2),
                'prior' => round(array_sum(array_column($byGroup[$key], 'prior')), 2),
            ])->values()->all();
        }

        $total = fn ($type, $col) => round(array_sum(array_column($sections[$type], $col)), 2);

        return [
            'from' => $from, 'to' => $to, 'year' => $year->year,
            'income' => $sections['income'], 'expense' => $sections['expense'],
            'totals' => [
                'income' => ['current' => $total('income', 'current'), 'prior' => $total('income', 'prior')],
                'expense' => ['current' => $total('expense', 'current'), 'prior' => $total('expense', 'prior')],
                'surplus' => [
                    'current' => round($total('income', 'current') - $total('expense', 'current'), 2),
                    'prior' => round($total('income', 'prior') - $total('expense', 'prior'), 2),
                ],
            ],
        ];
    }

    public function balanceSheet(FinancialYear $year, ?CarbonInterface $at = null): array
    {
        $at = Carbon::parse($at ?? $this->reportDate($year));
        $priorAt = Carbon::parse($year->starts_on)->subDay();

        $current = $this->position($at);
        $prior = $this->position($priorAt);

        $section = function (string $key) use ($current, $prior) {
            $lines = [];
            foreach ($current[$key] as $id => $line) {
                $lines[$id] = $line + ['prior' => 0.0];
            }
            foreach ($prior[$key] as $id => $line) {
                $lines[$id] = ($lines[$id] ?? ['label' => $line['label'], 'code' => $line['code'], 'current' => 0.0]);
                $lines[$id]['prior'] = $line['current'];
            }
            $lines = collect($lines)->sortBy('code')->values()->all();

            return ['lines' => $lines, 'current' => round(array_sum(array_column($lines, 'current')), 2), 'prior' => round(array_sum(array_column($lines, 'prior')), 2)];
        };

        $out = [
            'at' => $at, 'prior_at' => $priorAt, 'year' => $year->year,
            'non_current' => $section('non_current'),
            'current_assets' => $section('current_assets'),
            'liabilities' => $section('liabilities'),
            'funds' => $section('funds'),
        ];
        foreach (['current', 'prior'] as $col) {
            $out['total_assets'][$col] = round($out['non_current'][$col] + $out['current_assets'][$col], 2);
            $out['net_assets'][$col] = round($out['total_assets'][$col] - $out['liabilities'][$col], 2);
        }
        $out['balanced'] = abs($out['net_assets']['current'] - $out['funds']['current']) < 0.005
            && abs($out['net_assets']['prior'] - $out['funds']['prior']) < 0.005;

        return $out;
    }

    /** Both statements flattened to rows, for CSV and the closing snapshot. */
    public function rows(FinancialYear $year): array
    {
        $ie = $this->incomeAndExpenditure($year);
        $bs = $this->balanceSheet($year);
        $rows = [];
        foreach (['income' => 'Income', 'expense' => 'Expenditure'] as $type => $title) {
            foreach ($ie[$type] as $group) {
                foreach ($group['lines'] as $l) {
                    $rows[] = ['Income & expenditure', $title, $group['label'], $l['code'] . ' ' . $l['label'], $l['current'], $l['prior']];
                }
            }
            $rows[] = ['Income & expenditure', $title, 'Total', '', $ie['totals'][$type]['current'], $ie['totals'][$type]['prior']];
        }
        $rows[] = ['Income & expenditure', 'Surplus / (deficit)', '', '', $ie['totals']['surplus']['current'], $ie['totals']['surplus']['prior']];
        foreach (['non_current' => 'Non-current assets', 'current_assets' => 'Current assets', 'liabilities' => 'Liabilities', 'funds' => 'Funds'] as $key => $title) {
            foreach ($bs[$key]['lines'] as $l) {
                $rows[] = ['Balance sheet', $title, '', trim(($l['code'] ?? '') . ' ' . $l['label']), $l['current'], $l['prior']];
            }
            $rows[] = ['Balance sheet', $title, 'Total', '', $bs[$key]['current'], $bs[$key]['prior']];
        }
        $rows[] = ['Balance sheet', 'Net assets', '', '', $bs['net_assets']['current'], $bs['net_assets']['prior']];

        return $rows;
    }

    /** Headline figures stored when a year is closed, to show later if the books were changed afterwards. */
    public function snapshot(FinancialYear $year): array
    {
        $ie = $this->incomeAndExpenditure($year, $year->ends_on);
        $bs = $this->balanceSheet($year, $year->ends_on);

        return [
            'taken_at' => now()->toIso8601String(),
            'income' => $ie['totals']['income']['current'],
            'expenditure' => $ie['totals']['expense']['current'],
            'surplus' => $ie['totals']['surplus']['current'],
            'total_assets' => $bs['total_assets']['current'],
            'liabilities' => $bs['liabilities']['current'],
            'net_assets' => $bs['net_assets']['current'],
        ];
    }

    /** Differences between a closed year's snapshot and its books now (empty when they agree). */
    public function changesSinceClosing(FinancialYear $year): array
    {
        if (! $year->closing_snapshot) {
            return [];
        }
        $now = $this->snapshot($year);
        $changes = [];
        foreach (['income', 'expenditure', 'surplus', 'net_assets'] as $key) {
            $was = (float) ($year->closing_snapshot[$key] ?? 0);
            if (abs($was - $now[$key]) >= 0.01) {
                $changes[$key] = ['was' => $was, 'now' => $now[$key]];
            }
        }

        return $changes;
    }

    /**
     * Balance-sheet lines at a date. Assets are debit balances, liabilities and funds credit balances.
     *
     * @return array{non_current: array, current_assets: array, liabilities: array, funds: array}
     */
    private function position(Carbon $at): array
    {
        $yearStart = Carbon::create($at->year, 1, 1);
        $cumulative = $this->movements(null, $at);
        $accounts = Account::orderBy('code')->get()->keyBy('id');
        $out = ['non_current' => [], 'current_assets' => [], 'liabilities' => [], 'funds' => []];

        foreach ($cumulative as $id => $net) {
            $account = $accounts->get($id);
            if (! $account || in_array($account->type, ['income', 'expense'], true) || abs($net) < 0.005) {
                continue;
            }
            $line = ['label' => $account->name, 'code' => $account->code];
            match (true) {
                $account->type === 'asset' && in_array($account->subtype, ['fixed_asset', 'contra_asset'], true)
                    => $out['non_current'][$id] = $line + ['current' => round($net, 2)],
                $account->type === 'asset' => $out['current_assets'][$id] = $line + ['current' => round($net, 2)],
                $account->type === 'liability' => $out['liabilities'][$id] = $line + ['current' => round(-$net, 2)],
                default => $out['funds'][$id] = $line + ['current' => round(-$net, 2)],
            };
        }

        // Income less expenditure: earlier years into the accumulated fund, this year shown on its own line.
        $incomeExpense = fn (?Carbon $from, Carbon $to) => -round(collect($this->movements($from, $to))
            ->filter(fn ($net, $id) => in_array($accounts->get($id)?->type, ['income', 'expense'], true))->sum(), 2);
        $broughtForward = $incomeExpense(null, $yearStart->copy()->subDay());
        $forYear = $incomeExpense($yearStart, $at);
        if (abs($broughtForward) >= 0.005) {
            $out['funds']['bf'] = ['label' => 'Accumulated surplus brought forward', 'code' => '3999', 'current' => $broughtForward];
        }
        if (abs($forYear) >= 0.005) {
            $out['funds']['surplus'] = ['label' => 'Surplus / (deficit) for the year', 'code' => '3999z', 'current' => $forYear];
        }

        return $out;
    }

    /** Net debit (debit − credit) per account id for posted entries in a date range. */
    private function movements(?CarbonInterface $from, CarbonInterface $to): array
    {
        return DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED])
            ->where('journal_entries.entry_date', '<', Carbon::parse($to)->addDay()->toDateString())
            ->when($from, fn ($q) => $q->where('journal_entries.entry_date', '>=', Carbon::parse($from)->toDateString()))
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.debit) - SUM(journal_lines.credit) as net')
            ->pluck('net', 'account_id')
            ->map(fn ($v) => round((float) $v, 2))
            ->all();
    }
}
