<?php

namespace App\Services\Finance;

use App\Filament\Resources\BankAccounts\BankAccountResource;
use App\Filament\Resources\Budgets\BudgetResource;
use App\Filament\Resources\FinancialYears\FinancialYearResource;
use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Filament\Resources\Grants\GrantResource;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Filament\Resources\PaymentVouchers\PaymentVoucherResource;
use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankStatementLine;
use App\Models\Budget;
use App\Models\DepreciationRun;
use App\Models\FinancialYear;
use App\Models\FixedAsset;
use App\Models\Grant;
use App\Models\JournalEntry;
use App\Models\PaymentVoucher;
use App\Models\SalesInvoice;
use Illuminate\Support\Carbon;

/** Everything the Treasurer looks at first: money, who owes what, the year against budget, and what needs doing. */
class TreasurerDashboardService
{
    public function __construct(private LedgerService $ledger, private BudgetService $budgets)
    {
    }

    public function build(?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $year = $today->year;

        $banks = BankAccount::with('account')->where('is_active', true)->orderBy('id')->get()->map(function (BankAccount $b) {
            $rec = BankReconciliation::where('bank_account_id', $b->id)->orderByDesc('statement_date')->first();

            return [
                'bank' => $b,
                'balance' => $this->ledger->balance($b->account),
                'reconciled_to' => $rec?->statement_date,
                'difference' => $rec ? (float) $rec->difference : null,
                'unmatched' => $b->statementLines()->where('status', BankStatementLine::UNMATCHED)->count(),
            ];
        })->all();

        $budget = Budget::currentFor($year);
        $bva = $this->budgets->budgetVsActual($budget, $year, $today->month);
        $income = $bva['totals']['income'] ?? ['budget_ytd' => 0, 'actual_ytd' => 0, 'budget_year' => 0];
        $expense = $bva['totals']['expense'] ?? ['budget_ytd' => 0, 'actual_ytd' => 0, 'budget_year' => 0];
        $tracker = app(RevenueReportService::class)->nonDuesTracker($year, $year)[$year];
        $arrears = app(ArrearsService::class);

        return [
            'today' => $today,
            'banks' => $banks,
            'cash_total' => round(array_sum(array_column($banks, 'balance')), 2),
            'position' => [
                'member_receivables' => $this->ledger->balance(Account::system('member_receivables')),
                'other_receivables' => $this->ledger->balance(Account::system('other_receivables')),
                'payables' => $this->ledger->balance(Account::system('payables')),
                'member_credits' => $this->ledger->balance(Account::system('member_credits')),
                'grant_funds' => $this->ledger->balance(Account::system('grant_funds')),
            ],
            'budget' => $budget,
            'ytd' => [
                'income' => $income,
                'expense' => $expense,
                'surplus' => round($income['actual_ytd'] - $expense['actual_ytd'], 2),
                'budget_surplus' => round($income['budget_ytd'] - $expense['budget_ytd'], 2),
            ],
            'non_dues' => $tracker,
            'arrears' => $arrears->summary($arrears->rows()),
            'months' => $this->months($year, $today),
            'alerts' => $this->alerts($today),
        ];
    }

    /** Income and expenditure for each month of the year so far. */
    private function months(int $year, Carbon $today): array
    {
        $accounts = Account::whereIn('type', ['income', 'expense'])->pluck('type', 'id');
        $months = [];
        for ($m = 1; $m <= ($today->year === $year ? $today->month : 12); $m++) {
            $from = Carbon::create($year, $m, 1);
            $rows = collect($this->budgets->actualsByAccountAndCentre($from, $from->copy()->endOfMonth()));
            $months[] = [
                'label' => $from->format('M'),
                'income' => round($rows->filter(fn ($r) => $accounts[$r['account_id']] === 'income')->sum('amount'), 2),
                'expense' => round($rows->filter(fn ($r) => $accounts[$r['account_id']] === 'expense')->sum('amount'), 2),
            ];
        }

        return $months;
    }

    /** @return array<int, array{level: string, text: string, url: ?string}> */
    public function alerts(Carbon $today): array
    {
        $alerts = [];
        $add = function (string $level, string $text, ?string $url = null) use (&$alerts) {
            $alerts[] = compact('level', 'text', 'url');
        };
        $n = fn (int $count, string $word) => $count . ' ' . str($word)->plural($count);

        if ($c = PaymentVoucher::where('status', PaymentVoucher::DRAFT)->count()) {
            $add('info', $n($c, 'payment voucher') . ' waiting for approval', PaymentVoucherResource::getUrl('index', ['activeTab' => 'draft']));
        }
        if ($c = PaymentVoucher::where('status', PaymentVoucher::APPROVED)->count()) {
            $add('warning', $n($c, 'approved voucher') . ' waiting for two signatories to release payment', PaymentVoucherResource::getUrl('index', ['activeTab' => 'approved']));
        }

        foreach (BankAccount::where('is_active', true)->where('kind', '!=', 'cash')->get() as $bank) {
            $unmatched = $bank->statementLines()->where('status', BankStatementLine::UNMATCHED)->count();
            $last = BankReconciliation::where('bank_account_id', $bank->id)->max('statement_date');
            $hasActivity = $unmatched > 0 || $bank->statementLines()->exists() || abs($this->ledger->balance($bank->account)) >= 0.01;
            if ($unmatched) {
                $add('warning', "{$bank->name}: " . $n($unmatched, 'statement line') . ' not matched to the books', BankAccountResource::getUrl('reconcile', ['record' => $bank]));
            }
            if ($hasActivity && (! $last || Carbon::parse($last)->lt($today->copy()->subDays(45)))) {
                $add('warning', "{$bank->name} not reconciled since " . ($last ? Carbon::parse($last)->format('d M Y') : 'it was opened'), BankAccountResource::getUrl('reconcile', ['record' => $bank]));
            }
        }

        $overdue = SalesInvoice::whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])->whereDate('due_date', '<', $today)->get();
        if ($overdue->isNotEmpty()) {
            $add('warning', $n($overdue->count(), 'sales invoice') . ' overdue (ZMW ' . number_format($overdue->sum(fn ($i) => $i->balance()), 2) . ')', SalesInvoiceResource::getUrl('index', ['activeTab' => 'overdue']));
        }

        foreach (Grant::whereIn('status', ['awarded', 'active'])->whereNotNull('report_due_on')->whereDate('report_due_on', '<=', $today->copy()->addDays(30))->get() as $grant) {
            $add($grant->report_due_on->lt($today) ? 'danger' : 'warning',
                "Donor report for {$grant->title} " . ($grant->report_due_on->lt($today) ? 'was due ' : 'due ') . $grant->report_due_on->format('d M Y'),
                GrantResource::getUrl('view', ['record' => $grant]));
        }

        if ($c = FixedAsset::insuranceDue()->count()) {
            $add('warning', $n($c, 'asset') . ' with insurance lapsed or ending within 30 days', FixedAssetResource::getUrl('index', ['activeTab' => 'insurance']));
        }
        $lastMonthEnd = $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay();
        $lastRun = DepreciationRun::max('period_end');
        if (FixedAsset::active()->where('method', '!=', 'none')->exists() && (! $lastRun || Carbon::parse($lastRun)->lt($lastMonthEnd->copy()->subMonthsNoOverflow(2)->endOfMonth()))) {
            $add('info', 'Depreciation last run ' . ($lastRun ? 'to ' . Carbon::parse($lastRun)->format('d M Y') : 'never'), FixedAssetResource::getUrl('index'));
        }

        if ($c = JournalEntry::where('status', JournalEntry::DRAFT)->count()) {
            $add('info', $n($c, 'draft journal entry') . ' not posted', JournalEntryResource::getUrl('index'));
        }

        if (! Budget::where('year', $today->year)->whereIn('status', [Budget::BOARD_APPROVED, Budget::AGM_APPROVED])->exists()) {
            $add('warning', "No approved budget for {$today->year}", BudgetResource::getUrl('index'));
        }
        if ($today->month >= 10 && ! Budget::where('year', $today->year + 1)->exists()) {
            $add('info', 'Time to draft the ' . ($today->year + 1) . ' budget for Board approval', BudgetResource::getUrl('create'));
        }

        $previous = FinancialYear::where('year', $today->year - 1)->first();
        if ($previous?->isOpen() && $today->month >= 3) {
            $add('warning', "{$previous->label()} is still open: close it for the auditors", FinancialYearResource::getUrl('index'));
        }
        foreach (FinancialYear::where('status', FinancialYear::CLOSED)->where('year', '<', $today->year)->get() as $closed) {
            $add('info', "{$closed->label()} is closed but the auditors' report has not been recorded", FinancialYearResource::getUrl('index'));
        }

        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($alerts, fn ($a, $b) => $order[$a['level']] <=> $order[$b['level']]);

        return $alerts;
    }
}
