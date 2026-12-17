<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Trial balance for a financial year, as at a date. Balance-sheet accounts carry their full history;
 * income and expenditure count only this year, and earlier years' surplus is shown as one line
 * (accumulated surplus brought forward), so no year-end closing entries are needed.
 */
class TrialBalanceService
{
    /**
     * @return array{rows: array<int, array{account: ?Account, label: string, type: string, debit: float, credit: float}>, debit: float, credit: float, balanced: bool, as_at: Carbon, from: Carbon}
     */
    public function build(FinancialYear $year, ?CarbonInterface $asAt = null): array
    {
        $from = Carbon::parse($year->starts_on)->startOfDay();
        $asAt = Carbon::parse($asAt ?? $year->ends_on)->min(Carbon::parse($year->ends_on))->max($from);

        $posted = fn ($q) => $q->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED]);

        $sums = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->tap($posted)
            ->where('journal_entries.entry_date', '<', $asAt->copy()->addDay()->toDateString())
            ->where(fn ($q) => $q->whereIn('accounts.type', ['asset', 'liability', 'equity'])
                ->orWhere('journal_entries.entry_date', '>=', $from->toDateString()))
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.debit) as dr, SUM(journal_lines.credit) as cr')
            ->get()
            ->keyBy('account_id');

        $rows = [];
        foreach (Account::orderBy('code')->get() as $account) {
            $s = $sums->get($account->id);
            $net = round((float) ($s->dr ?? 0) - (float) ($s->cr ?? 0), 2);
            if ($net == 0.0) {
                continue;
            }
            $rows[] = ['account' => $account, 'label' => $account->label(), 'type' => $account->type,
                'debit' => max($net, 0), 'credit' => max(-$net, 0)];
        }

        // Net income and expenditure of all earlier years = surplus (credit) or deficit (debit) brought forward.
        $prior = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->tap($posted)
            ->whereIn('accounts.type', ['income', 'expense'])
            ->where('journal_entries.entry_date', '<', $from->toDateString())
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as dr, COALESCE(SUM(journal_lines.credit), 0) as cr')
            ->first();
        $priorNet = round((float) $prior->dr - (float) $prior->cr, 2);
        if ($priorNet != 0.0) {
            $rows[] = ['account' => null, 'label' => 'Accumulated surplus brought forward (earlier years)', 'type' => 'equity',
                'debit' => max($priorNet, 0), 'credit' => max(-$priorNet, 0)];
        }

        $order = ['asset' => 1, 'liability' => 2, 'equity' => 3, 'income' => 4, 'expense' => 5];
        usort($rows, fn ($a, $b) => [$order[$a['type']], $a['account']?->code ?? 'zzz'] <=> [$order[$b['type']], $b['account']?->code ?? 'zzz']);

        $debit = round(array_sum(array_column($rows, 'debit')), 2);
        $credit = round(array_sum(array_column($rows, 'credit')), 2);

        return ['rows' => $rows, 'debit' => $debit, 'credit' => $credit, 'balanced' => abs($debit - $credit) < 0.005, 'as_at' => $asAt, 'from' => $from];
    }
}
