<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FinanceAuditLog;
use App\Models\Grant;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Donor funds, on the grant's own cost centre.
 *  - Funds received: Dr Bank / Cr Restricted grant funds (liability) — or Grant income if unrestricted.
 *  - Spending: payment vouchers charged to the grant's cost centre.
 *  - Recognise: charge the indirect admin fee (Dr Grant project expenditure / Cr Grant admin fee recovery),
 *    then release restricted funds to income as they are spent (Dr Restricted funds / Cr Grant income).
 */
class GrantService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function recordFunds(Grant $grant, CarbonInterface|string $on, float $amount, BankAccount $bank, ?string $reference = null, ?User $by = null): JournalEntry
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount received.']);
        }

        $entry = $this->ledger->post([
            'entry_date' => $on,
            'description' => "Grant funds received: {$grant->donor} · {$grant->title}",
            'reference' => $reference ?: $grant->reference,
            'source' => $grant,
            'source_event' => $this->nextEvent($grant, 'funds'),
            'type' => 'auto',
        ], [
            ['account_id' => $bank->account_id, 'cost_centre_id' => $grant->cost_centre_id, 'debit' => $amount],
            ['account_id' => Account::system($grant->is_restricted ? 'grant_funds' : 'grant_income')->id, 'cost_centre_id' => $grant->cost_centre_id, 'credit' => $amount],
        ], $by);

        if (in_array($grant->status, ['proposal', 'awarded'], true)) {
            $grant->update(['status' => 'active']);
        }
        FinanceAuditLog::record('grant.funds', "Received ZMW " . number_format($amount, 2) . " from {$grant->donor} ({$entry->number})", $grant);

        return $entry;
    }

    /**
     * Bring the grant's books up to date: charge the admin fee on direct costs so far and, for restricted
     * grants, move the amount spent from restricted funds to income. Returns what was posted.
     *
     * @return array{admin_fee: float, recognised: float}
     */
    public function recognise(Grant $grant, CarbonInterface|string|null $on = null, ?User $by = null): array
    {
        $on = Carbon::parse($on ?? now());

        return DB::transaction(function () use ($grant, $on, $by) {
            $s = $this->summary($grant);
            $fee = round($s['direct_costs'] * (float) $grant->admin_fee_rate / 100 - $s['admin_fee'], 2);

            if ($fee > 0) {
                $this->ledger->post([
                    'entry_date' => $on,
                    'description' => "Indirect admin fee ({$grant->admin_fee_rate}%): {$grant->title}",
                    'source' => $grant,
                    'source_event' => $this->nextEvent($grant, 'admin_fee'),
                    'type' => 'auto',
                ], [
                    ['account_id' => $this->projectExpenseAccount()->id, 'cost_centre_id' => $grant->cost_centre_id, 'debit' => $fee, 'description' => 'Indirect admin fee'],
                    ['account_id' => Account::system('grant_admin_fee')->id, 'cost_centre_id' => \App\Models\CostCentre::byCode('ADM')?->id, 'credit' => $fee],
                ], $by);
            } else {
                $fee = 0.0;
            }

            $recognise = 0.0;
            if ($grant->is_restricted) {
                $s = $this->summary($grant);
                $recognise = round(min($s['total_costs'] - $s['recognised'], $s['unspent_restricted']), 2);
                if ($recognise > 0) {
                    $this->ledger->post([
                        'entry_date' => $on,
                        'description' => "Grant income recognised (spent): {$grant->title}",
                        'source' => $grant,
                        'source_event' => $this->nextEvent($grant, 'recognised'),
                        'type' => 'auto',
                    ], [
                        ['account_id' => Account::system('grant_funds')->id, 'cost_centre_id' => $grant->cost_centre_id, 'debit' => $recognise],
                        ['account_id' => Account::system('grant_income')->id, 'cost_centre_id' => $grant->cost_centre_id, 'credit' => $recognise],
                    ], $by);
                } else {
                    $recognise = 0.0;
                }
            }

            if ($fee > 0 || $recognise > 0) {
                FinanceAuditLog::record('grant.recognised', "Grant {$grant->title}: admin fee ZMW " . number_format($fee, 2) . ', income recognised ZMW ' . number_format($recognise, 2), $grant);
            }

            return ['admin_fee' => $fee, 'recognised' => $recognise];
        });
    }

    /**
     * The grant's position from posted entries on its cost centre.
     *
     * @return array{received: float, direct_costs: float, admin_fee: float, total_costs: float, recognised: float, unspent_restricted: float, funds_left: float, awarded: float}
     */
    public function summary(Grant $grant): array
    {
        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED])
            ->where('journal_lines.cost_centre_id', $grant->cost_centre_id)
            ->selectRaw("accounts.type, accounts.system_key,
                CASE WHEN journal_entries.source_type = ? AND journal_entries.source_id = ? AND journal_entries.source_event LIKE 'admin_fee%' THEN 1 ELSE 0 END as is_fee,
                CASE WHEN journal_entries.source_type = ? AND journal_entries.source_id = ? AND journal_entries.source_event LIKE 'funds%' THEN 1 ELSE 0 END as is_funds,
                SUM(journal_lines.debit) as dr, SUM(journal_lines.credit) as cr", [$grant->getMorphClass(), $grant->id, $grant->getMorphClass(), $grant->id])
            ->groupBy('accounts.type', 'accounts.system_key', 'is_fee', 'is_funds')
            ->get();

        $expense = $rows->where('type', 'expense');
        $direct = round((float) $expense->where('is_fee', 0)->sum(fn ($r) => $r->dr - $r->cr), 2);
        $fee = round((float) $expense->where('is_fee', 1)->sum(fn ($r) => $r->dr - $r->cr), 2);
        $received = round((float) $rows->where('is_funds', 1)->where('type', '!=', 'asset')->sum(fn ($r) => $r->cr - $r->dr), 2);
        $restricted = round((float) $rows->where('system_key', 'grant_funds')->sum(fn ($r) => $r->cr - $r->dr), 2);
        $recognised = $grant->is_restricted
            ? round((float) $rows->where('system_key', 'grant_income')->sum(fn ($r) => $r->cr - $r->dr), 2)
            : round($direct + $fee, 2);

        return [
            'awarded' => round((float) $grant->amount, 2),
            'received' => $received,
            'direct_costs' => $direct,
            'admin_fee' => $fee,
            'total_costs' => round($direct + $fee, 2),
            'recognised' => $recognised,
            'unspent_restricted' => $restricted,
            'funds_left' => round($received - $direct - $fee, 2),
        ];
    }

    /**
     * Donor report: each budget line against spending on that account, plus anything spent off-budget.
     *
     * @return array<int, array{label: string, budget: float, spent: float, remaining: float}>
     */
    public function budgetReport(Grant $grant): array
    {
        $spent = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED])
            ->where('journal_lines.cost_centre_id', $grant->cost_centre_id)
            ->where('accounts.type', 'expense')
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.debit - journal_lines.credit) as spent')
            ->pluck('spent', 'account_id')
            ->map(fn ($v) => round((float) $v, 2));

        $rows = [];
        $budgeted = $grant->budgetLines()->with('account')->get()->groupBy('account_id');
        foreach ($budgeted as $accountId => $lines) {
            $budget = round((float) $lines->sum('amount'), 2);
            $used = (float) $spent->pull($accountId, 0);
            $rows[] = ['label' => $lines->pluck('description')->filter()->implode('; ') ?: $lines->first()->account->label(),
                'account' => $lines->first()->account->label(), 'budget' => $budget, 'spent' => $used, 'remaining' => round($budget - $used, 2)];
        }
        foreach ($spent as $accountId => $used) {
            if ($used != 0.0) {
                $account = Account::find($accountId);
                $rows[] = ['label' => 'Not in the grant budget', 'account' => $account?->label(), 'budget' => 0.0, 'spent' => $used, 'remaining' => -$used];
            }
        }

        return $rows;
    }

    private function projectExpenseAccount(): Account
    {
        return Account::where('code', '5950')->first() ?? Account::where('type', 'expense')->orderBy('code')->firstOrFail();
    }

    /** Postings for the same grant need distinct source events: funds:1, funds:2, ... */
    private function nextEvent(Grant $grant, string $prefix): string
    {
        $n = JournalEntry::where('source_type', $grant->getMorphClass())->where('source_id', $grant->id)
            ->where('source_event', 'like', $prefix . ':%')->count();

        return $prefix . ':' . ($n + 1);
    }
}
