<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\FinanceAuditLog;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only way into the books. Every entry must balance (total debits = total credits),
 * use active accounts, and fall in an open financial year. Posted entries are immutable.
 */
class LedgerService
{
    /**
     * Record and post an entry in one step (automatic postings, opening balances).
     *
     * @param  array{entry_date: CarbonInterface|string, description: string, type?: string, reference?: ?string, source?: ?Model, source_event?: ?string}  $data
     * @param  array<int, array{account_id: int, debit?: float|string|null, credit?: float|string|null, cost_centre_id?: ?int, business_profile_id?: ?int, description?: ?string}>  $lines
     */
    public function post(array $data, array $lines, ?User $by = null): JournalEntry
    {
        return DB::transaction(function () use ($data, $lines, $by) {
            $entry = $this->createDraft($data, $lines, $by);

            return $this->postDraft($entry, $by);
        });
    }

    /** Save an entry as a draft (manual journals start here). */
    public function createDraft(array $data, array $lines, ?User $by = null): JournalEntry
    {
        $lines = $this->normaliseLines($lines);
        $date = Carbon::parse($data['entry_date'])->startOfDay();
        $source = $data['source'] ?? null;

        return DB::transaction(function () use ($data, $lines, $by, $date, $source) {
            $entry = JournalEntry::create([
                'entry_date' => $date->toDateString(),
                'financial_year_id' => FinancialYear::forDate($date)->id,
                'type' => $data['type'] ?? ($source ? 'auto' : 'manual'),
                'status' => JournalEntry::DRAFT,
                'description' => $data['description'],
                'reference' => $data['reference'] ?? null,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'source_event' => $data['source_event'] ?? null,
                'reversal_of_id' => $data['reversal_of_id'] ?? null,
                'created_by' => $by?->id ?? auth()->id(),
            ]);
            $entry->lines()->createMany($lines);

            return $entry->load('lines');
        });
    }

    /** Replace a draft's header and lines (editing a draft journal). */
    public function updateDraft(JournalEntry $entry, array $data, array $lines): JournalEntry
    {
        if (! $entry->isDraft()) {
            throw ValidationException::withMessages(['entry' => 'Only draft entries can be edited.']);
        }
        $lines = $this->normaliseLines($lines);
        $date = Carbon::parse($data['entry_date']);

        return DB::transaction(function () use ($entry, $data, $lines, $date) {
            $entry->update([
                'entry_date' => $date->toDateString(),
                'financial_year_id' => FinancialYear::forDate($date)->id,
                'type' => $data['type'] ?? $entry->type,
                'description' => $data['description'],
                'reference' => $data['reference'] ?? null,
            ]);
            $entry->lines()->delete();
            $entry->lines()->createMany($lines);

            return $entry->load('lines');
        });
    }

    /** Check a draft and post it: it gets a voucher number and becomes part of the books. */
    public function postDraft(JournalEntry $entry, ?User $by = null): JournalEntry
    {
        return DB::transaction(function () use ($entry, $by) {
            $entry = JournalEntry::whereKey($entry->id)->lockForUpdate()->with('lines.account')->firstOrFail();
            if (! $entry->isDraft()) {
                throw ValidationException::withMessages(['entry' => 'This entry is already posted.']);
            }

            $year = FinancialYear::forDate($entry->entry_date);
            if (! $year->isOpen()) {
                throw ValidationException::withMessages(['entry_date' => "{$year->label()} is {$year->status}: entries can no longer be posted to it."]);
            }

            $this->assertBalanced($entry->lines->map(fn ($l) => ['debit' => $l->debit, 'credit' => $l->credit, 'account_id' => $l->account_id])->all());
            foreach ($entry->lines as $line) {
                if (! $line->account?->is_active) {
                    throw ValidationException::withMessages(['lines' => "Account {$line->account?->label()} is inactive."]);
                }
            }

            $entry->update([
                'number' => $this->nextNumber($year),
                'financial_year_id' => $year->id,
                'status' => JournalEntry::POSTED,
                'posted_by' => $by?->id ?? auth()->id(),
                'posted_at' => now(),
            ]);

            if ($entry->type !== 'auto') {
                FinanceAuditLog::record('journal.posted', "Posted {$entry->number}: {$entry->description}", $entry, ['amount' => $entry->totalDebit()]);
            }

            return $entry->fresh('lines');
        });
    }

    /** Cancel a posted entry by posting its mirror image. The original stays, marked reversed. */
    public function reverse(JournalEntry $entry, string $reason, CarbonInterface|string|null $date = null, ?User $by = null): JournalEntry
    {
        return DB::transaction(function () use ($entry, $reason, $date, $by) {
            $entry = JournalEntry::whereKey($entry->id)->lockForUpdate()->with('lines')->firstOrFail();
            if (! $entry->isPosted()) {
                throw ValidationException::withMessages(['entry' => 'Only posted entries can be reversed.']);
            }

            $reversal = $this->post([
                'entry_date' => $this->openDate($date ?? now()),
                'description' => "Reversal of {$entry->number}: {$reason}",
                'type' => 'reversal',
                'reference' => $entry->number,
                'reversal_of_id' => $entry->id,
            ], $entry->lines->map(fn ($l) => [
                'account_id' => $l->account_id,
                'cost_centre_id' => $l->cost_centre_id,
                'business_profile_id' => $l->business_profile_id,
                'description' => $l->description,
                'debit' => $l->credit,
                'credit' => $l->debit,
            ])->all(), $by);

            $entry->update(['status' => JournalEntry::REVERSED, 'reversed_by_id' => $reversal->id]);
            FinanceAuditLog::record('journal.reversed', "Reversed {$entry->number} with {$reversal->number}: {$reason}", $entry);

            return $reversal;
        });
    }

    /**
     * Postings for a date in a closed year go to today instead: closed books are never reopened by a late record.
     */
    public function openDate(CarbonInterface|string $date): Carbon
    {
        $date = Carbon::parse($date)->startOfDay();

        return FinancialYear::forDate($date)->isOpen() ? $date : now()->startOfDay();
    }

    /** Balance of an account (positive = its normal side) from posted entries, optionally between dates. */
    public function balance(Account $account, ?CarbonInterface $to = null, ?CarbonInterface $from = null, ?int $businessProfileId = null): float
    {
        $row = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', $account->id)
            ->whereIn('journal_entries.status', [JournalEntry::POSTED, JournalEntry::REVERSED])
            ->when($to, fn ($q) => $q->where('journal_entries.entry_date', '<', $to->copy()->addDay()->toDateString()))
            ->when($from, fn ($q) => $q->where('journal_entries.entry_date', '>=', $from->toDateString()))
            ->when($businessProfileId, fn ($q) => $q->where('journal_lines.business_profile_id', $businessProfileId))
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as dr, COALESCE(SUM(journal_lines.credit), 0) as cr')
            ->first();

        $net = round((float) $row->dr - (float) $row->cr, 2);

        return $account->isDebitNormal() ? $net : -$net;
    }

    public function nextNumber(FinancialYear $year): string
    {
        $prefix = 'JV-' . $year->year . '-';
        $last = JournalEntry::where('number', 'like', $prefix . '%')->orderByDesc('number')->value('number');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    /** Drop empty lines, round to cents, and check the entry balances. */
    private function normaliseLines(array $lines): array
    {
        $clean = [];
        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }
            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages(['lines' => 'Amounts cannot be negative.']);
            }
            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages(['lines' => 'A line is either a debit or a credit, not both.']);
            }
            if (empty($line['account_id'])) {
                throw ValidationException::withMessages(['lines' => 'Every line needs an account.']);
            }
            $clean[] = [
                'account_id' => (int) $line['account_id'],
                'cost_centre_id' => $line['cost_centre_id'] ?? null,
                'business_profile_id' => $line['business_profile_id'] ?? null,
                'description' => $line['description'] ?? null,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        $this->assertBalanced($clean);

        return $clean;
    }

    private function assertBalanced(array $lines): void
    {
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['lines' => 'An entry needs at least two lines.']);
        }

        $cents = fn (string $side) => array_sum(array_map(fn ($l) => (int) round(((float) ($l[$side] ?? 0)) * 100), $lines));
        $dr = $cents('debit');
        $cr = $cents('credit');
        if ($dr !== $cr) {
            throw ValidationException::withMessages([
                'lines' => sprintf('Debits (%s) and credits (%s) must be equal.', number_format($dr / 100, 2), number_format($cr / 100, 2)),
            ]);
        }
    }
}
