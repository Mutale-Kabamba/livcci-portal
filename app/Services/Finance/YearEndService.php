<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\Budget;
use App\Models\BusinessProfile;
use App\Models\DepreciationRun;
use App\Models\FinanceAuditLog;
use App\Models\FinancialYear;
use App\Models\FixedAsset;
use App\Models\Grant;
use App\Models\JournalEntry;
use App\Models\PaymentVoucher;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Year-end close, the auditors' sign-off, and the figures for the Treasurer's AGM report. */
class YearEndService
{
    public function __construct(
        private FinancialStatementsService $statements,
        private TrialBalanceService $trialBalance,
        private LedgerService $ledger,
    ) {
    }

    /**
     * Checks before closing. Blocking items stop the close; the rest are warnings the Treasurer can accept.
     *
     * @return array<int, array{label: string, ok: bool, blocking: bool, detail: ?string}>
     */
    public function checklist(FinancialYear $year): array
    {
        $end = Carbon::parse($year->ends_on);
        $checks = [];

        $drafts = $year->entries()->where('status', JournalEntry::DRAFT)->count();
        $checks[] = ['label' => 'No draft journal entries', 'ok' => $drafts === 0, 'blocking' => true,
            'detail' => $drafts ? "{$drafts} draft " . str('entry')->plural($drafts) . ' to post or delete' : null];

        $tb = $this->trialBalance->build($year);
        $checks[] = ['label' => 'Trial balance balances', 'ok' => $tb['balanced'], 'blocking' => true,
            'detail' => $tb['balanced'] ? null : 'Debits ' . number_format($tb['debit'], 2) . ' and credits ' . number_format($tb['credit'], 2)];

        $checks[] = ['label' => 'The year has ended', 'ok' => now()->gt($end->copy()->endOfDay()), 'blocking' => false,
            'detail' => now()->gt($end->copy()->endOfDay()) ? null : 'Closing early stops any more postings dated in ' . $year->year];

        $depreciable = FixedAsset::active()->where('method', '!=', 'none')->whereDate('acquired_on', '<=', $end)->exists();
        $lastRun = DepreciationRun::max('period_end');
        $checks[] = ['label' => 'Depreciation charged to ' . $end->format('d M Y'), 'ok' => ! $depreciable || ($lastRun && Carbon::parse($lastRun)->gte($end)), 'blocking' => false,
            'detail' => $depreciable && (! $lastRun || Carbon::parse($lastRun)->lt($end)) ? 'Last run: ' . ($lastRun ? Carbon::parse($lastRun)->format('d M Y') : 'never') : null];

        foreach (BankAccount::where('is_active', true)->where('kind', '!=', 'cash')->get() as $bank) {
            $active = abs($this->ledger->balance($bank->account, $end)) >= 0.01 || $bank->statementLines()->exists();
            if (! $active) {
                continue;
            }
            $rec = BankReconciliation::where('bank_account_id', $bank->id)->whereDate('statement_date', '>=', $end)->orderBy('statement_date')->first();
            $ok = $rec && abs((float) $rec->difference) < 0.01;
            $checks[] = ['label' => "{$bank->name} reconciled at year end", 'ok' => $ok, 'blocking' => false,
                'detail' => $ok ? null : ($rec ? 'Signed off with a difference of ' . number_format((float) $rec->difference, 2) : 'No reconciliation signed off on or after ' . $end->format('d M Y'))];
        }

        $unpaid = PaymentVoucher::where('status', PaymentVoucher::APPROVED)->whereDate('voucher_date', '<=', $end)->count();
        $checks[] = ['label' => 'Approved payment vouchers paid', 'ok' => $unpaid === 0, 'blocking' => false,
            'detail' => $unpaid ? "{$unpaid} approved but not yet paid" : null];

        $grants = Grant::whereIn('status', ['active', 'closed'])->get()->filter(function (Grant $g) {
            $s = app(GrantService::class)->summary($g);

            return $g->is_restricted && $s['total_costs'] - $s['recognised'] >= 0.01 && $s['unspent_restricted'] >= 0.01;
        });
        $checks[] = ['label' => 'Grant income brought up to date', 'ok' => $grants->isEmpty(), 'blocking' => false,
            'detail' => $grants->isNotEmpty() ? 'Run "Update grant books" on: ' . $grants->pluck('title')->implode(', ') : null];

        $previous = FinancialYear::where('year', $year->year - 1)->first();
        if ($previous) {
            $checks[] = ['label' => 'FY ' . ($year->year - 1) . ' closed', 'ok' => ! $previous->isOpen(), 'blocking' => false,
                'detail' => $previous->isOpen() ? 'Close the earlier year first so its figures are fixed' : null];
        }

        return $checks;
    }

    public function close(FinancialYear $year, ?User $by = null): FinancialYear
    {
        if (! $year->isOpen()) {
            throw ValidationException::withMessages(['year' => "{$year->label()} is not open."]);
        }
        $blocking = collect($this->checklist($year))->filter(fn ($c) => $c['blocking'] && ! $c['ok']);
        if ($blocking->isNotEmpty()) {
            throw ValidationException::withMessages(['year' => $blocking->map(fn ($c) => $c['label'] . ($c['detail'] ? ": {$c['detail']}" : ''))->implode('; ')]);
        }

        $snapshot = $this->statements->snapshot($year);
        $year->update(['status' => FinancialYear::CLOSED, 'closed_by' => $by?->id, 'closed_at' => now(), 'closing_snapshot' => $snapshot]);
        FinanceAuditLog::record('year.closed', "Closed {$year->label()}: surplus ZMW " . number_format($snapshot['surplus'], 2) . ', net assets ZMW ' . number_format($snapshot['net_assets'], 2), $year);

        return $year;
    }

    /** Record the external auditors' report; the year can then never be reopened. */
    public function markAudited(FinancialYear $year, array $data, ?User $by = null): FinancialYear
    {
        if ($year->status !== FinancialYear::CLOSED) {
            throw ValidationException::withMessages(['year' => 'Close the year before recording the audit.']);
        }
        if (empty($data['audit_report_path'])) {
            throw ValidationException::withMessages(['audit_report_path' => "Upload the auditors' report."]);
        }
        if (! array_key_exists($data['audit_opinion'] ?? '', FinancialYear::OPINIONS)) {
            throw ValidationException::withMessages(['audit_opinion' => "Choose the auditors' opinion."]);
        }

        $year->update([
            'status' => FinancialYear::AUDITED,
            'auditor_name' => $data['auditor_name'],
            'audit_opinion' => $data['audit_opinion'],
            'audit_signed_on' => $data['audit_signed_on'],
            'audit_report_path' => $data['audit_report_path'],
            'audited_statements_path' => $data['audited_statements_path'] ?? null,
            'audited_by' => $by?->id,
            'audited_at' => now(),
        ]);
        FinanceAuditLog::record('year.audited', "{$year->label()} audited by {$data['auditor_name']}: " . FinancialYear::OPINIONS[$data['audit_opinion']] . ' opinion', $year);

        return $year;
    }

    /** Every figure the Treasurer's AGM report needs, from the books. */
    public function agmFigures(FinancialYear $year): array
    {
        $ie = $this->statements->incomeAndExpenditure($year);
        $bs = $this->statements->balanceSheet($year);
        $tracker = app(RevenueReportService::class)->nonDuesTracker($year->year - 1, $year->year);
        $budget = Budget::currentFor($year->year);
        $bva = $budget ? app(BudgetService::class)->budgetVsActual($budget, $year->year, (int) $ie['to']->month) : null;

        $cash = collect($bs['current_assets']['lines'])->filter(fn ($l) => in_array(Account::where('code', $l['code'])->value('subtype'), ['cash', 'bank'], true));

        $grants = Grant::whereIn('status', ['active', 'closed'])->orderBy('title')->get()->map(function (Grant $g) {
            $s = app(GrantService::class)->summary($g);

            return ['title' => $g->title, 'donor' => $g->donor, 'status' => Grant::STATUSES[$g->status] ?? $g->status, 'awarded' => $s['awarded'], 'received' => $s['received'], 'spent' => $s['total_costs'], 'left' => $s['funds_left']];
        })->all();

        $arrears = app(ArrearsService::class);
        $arrearsRows = $arrears->rows();

        return [
            'year' => $year->year,
            'to' => $ie['to'],
            'ie' => $ie,
            'bs' => $bs,
            'cash' => ['current' => round($cash->sum('current'), 2), 'prior' => round($cash->sum('prior'), 2)],
            'streams' => $tracker,
            'budget' => $budget ? [
                'label' => $budget->label(),
                'income' => $bva['totals']['income'] ?? ['budget_year' => 0, 'actual_ytd' => 0],
                'expense' => $bva['totals']['expense'] ?? ['budget_year' => 0, 'actual_ytd' => 0],
            ] : null,
            'members' => [
                'good' => BusinessProfile::where('standing', BusinessProfile::STANDING_GOOD)->count(),
                'voting_suspended' => BusinessProfile::where('standing', BusinessProfile::STANDING_VOTING_SUSPENDED)->count(),
                'suspended' => BusinessProfile::where('standing', BusinessProfile::STANDING_SUSPENDED)->count(),
                'honorary' => BusinessProfile::where('standing', BusinessProfile::STANDING_HONORARY)->count(),
            ],
            'arrears' => $arrears->summary($arrearsRows),
            'grants' => $grants,
            'assets' => app(FixedAssetService::class)->reconcile($ie['to']),
            'audit' => $year->status === FinancialYear::AUDITED ? [
                'auditor' => $year->auditor_name,
                'opinion' => FinancialYear::OPINIONS[$year->audit_opinion] ?? $year->audit_opinion,
                'signed_on' => $year->audit_signed_on,
            ] : null,
        ];
    }
}
