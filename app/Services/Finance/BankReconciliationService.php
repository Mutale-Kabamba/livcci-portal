<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankStatementLine;
use App\Models\FinanceAuditLog;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bank statements in, matched against the ledger. A statement line is matched to the ledger line
 * on the bank's account with the same amount (money in = debit, money out = credit).
 */
class BankReconciliationService
{
    /** Days either side of the statement date a ledger line may fall and still auto-match. */
    public const MATCH_WINDOW_DAYS = 7;

    public function __construct(private LedgerService $ledger)
    {
    }

    // ── Import ───────────────────────────────────────────────────

    /**
     * Import a CSV statement. Recognises columns by their heading: date; description / narration /
     * details; reference; either amount (signed) or debit/withdrawal and credit/deposit; balance.
     * Lines already imported are skipped.
     *
     * @return array{imported: int, skipped: int, batch: string}
     */
    public function importCsv(BankAccount $bank, string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'The file could not be read.']);
        }

        $columns = null;
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            if ($columns === null) {
                $columns = $this->detectColumns($row);
                continue;
            }
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);

        if (! $columns || ! isset($columns['date']) || (! isset($columns['amount']) && ! isset($columns['in']) && ! isset($columns['out']))) {
            throw ValidationException::withMessages(['file' => 'The first row must be headings, with a Date column and either Amount or Debit/Credit (money out / money in) columns.']);
        }

        $batch = (string) Str::uuid();
        $seen = [];
        $imported = $skipped = 0;

        DB::transaction(function () use ($rows, $columns, $bank, $batch, &$seen, &$imported, &$skipped) {
            foreach ($rows as $i => $row) {
                $get = fn (string $key) => isset($columns[$key]) ? trim((string) ($row[$columns[$key]] ?? '')) : '';

                $date = $this->parseDate($get('date'));
                if (! $date) {
                    throw ValidationException::withMessages(['file' => 'Row ' . ($i + 2) . ': "' . $get('date') . '" is not a date.']);
                }
                $amount = isset($columns['amount'])
                    ? $this->parseAmount($get('amount'))
                    : round($this->parseAmount($get('in')) - abs($this->parseAmount($get('out'))), 2);
                if ($amount == 0.0) {
                    $skipped++;

                    continue;
                }

                $description = Str::limit($get('description'), 250, '');
                $reference = Str::limit($get('reference'), 250, '');
                // Identical lines in one statement (two equal charges on a day) are told apart by their order.
                $key = implode('|', [$date->toDateString(), number_format($amount, 2, '.', ''), $reference, $description]);
                $seen[$key] = ($seen[$key] ?? 0) + 1;
                $fingerprint = hash('sha256', $key . '|' . $seen[$key]);

                if (BankStatementLine::where('bank_account_id', $bank->id)->where('fingerprint', $fingerprint)->exists()) {
                    $skipped++;

                    continue;
                }

                BankStatementLine::create([
                    'bank_account_id' => $bank->id,
                    'transaction_date' => $date->toDateString(),
                    'description' => $description ?: null,
                    'reference' => $reference ?: null,
                    'amount' => $amount,
                    'balance' => $get('balance') !== '' ? $this->parseAmount($get('balance')) : null,
                    'import_batch' => $batch,
                    'fingerprint' => $fingerprint,
                    'status' => BankStatementLine::UNMATCHED,
                ]);
                $imported++;
            }
        });

        FinanceAuditLog::record('bank.imported', "Imported {$imported} statement lines into {$bank->name}" . ($skipped ? " ({$skipped} skipped)" : ''), $bank);

        return ['imported' => $imported, 'skipped' => $skipped, 'batch' => $batch];
    }

    private function detectColumns(array $headings): array
    {
        $map = [];
        foreach ($headings as $i => $heading) {
            $h = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $heading)));
            $key = match (true) {
                str_contains($h, 'balance') => 'balance',
                str_contains($h, 'date') && ! str_contains($h, 'value') => 'date',
                in_array($h, ['description', 'narration', 'details', 'particulars', 'transaction details', 'memo'], true) => 'description',
                str_contains($h, 'ref') || str_contains($h, 'cheque') => 'reference',
                in_array($h, ['debit', 'withdrawal', 'withdrawals', 'money out', 'paid out', 'dr'], true) => 'out',
                in_array($h, ['credit', 'deposit', 'deposits', 'money in', 'paid in', 'cr'], true) => 'in',
                in_array($h, ['amount', 'amount (zmw)', 'value'], true) => 'amount',
                default => null,
            };
            if ($key && ! isset($map[$key])) {
                $map[$key] = $i;
            }
        }
        if (! isset($map['date']) && $headings) {
            return [];
        }

        return $map;
    }

    private function parseDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd M Y', 'd-M-Y', 'd/m/y', 'j/n/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date;
                }
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseAmount(string $value): float
    {
        $value = trim(str_replace([',', 'ZMW', 'K', ' '], '', $value));
        $negative = str_starts_with($value, '(') && str_ends_with($value, ')') || str_ends_with(strtoupper($value), 'DR');
        $number = (float) preg_replace('/[^0-9.\-]/', '', $value);

        return round($negative ? -abs($number) : $number, 2);
    }

    // ── Matching ─────────────────────────────────────────────────

    /** Posted ledger lines on this bank account that no statement line is matched to yet. */
    public function unmatchedLedgerLines(BankAccount $bank, ?CarbonInterface $to = null): Collection
    {
        return JournalLine::query()
            ->with('entry')
            ->where('account_id', $bank->account_id)
            ->whereHas('entry', fn (Builder $q) => $q->whereIn('status', [JournalEntry::POSTED, JournalEntry::REVERSED])
                ->when($to, fn ($q) => $q->where('entry_date', '<', Carbon::parse($to)->addDay()->toDateString())))
            ->whereNotIn('id', BankStatementLine::whereNotNull('journal_line_id')->select('journal_line_id'))
            ->get()
            ->sortBy(fn ($l) => $l->entry->entry_date->toDateString() . sprintf('%010d', $l->id))
            ->values();
    }

    public static function signed(JournalLine $line): float
    {
        return round((float) $line->debit - (float) $line->credit, 2);
    }

    /** Match every statement line that has exactly one sensible partner. Returns how many matched. */
    public function autoMatch(BankAccount $bank, ?User $by = null): int
    {
        $ledger = $this->unmatchedLedgerLines($bank);
        $matched = 0;

        $statement = $bank->statementLines()->where('status', BankStatementLine::UNMATCHED)->orderBy('transaction_date')->orderBy('id')->get();
        foreach ($statement as $line) {
            $candidates = $ledger->filter(fn (JournalLine $l) => abs(self::signed($l) - (float) $line->amount) < 0.005
                && abs($l->entry->entry_date->diffInDays($line->transaction_date, false)) <= self::MATCH_WINDOW_DAYS);
            if ($candidates->isEmpty()) {
                continue;
            }

            $ref = strtolower((string) $line->reference . ' ' . $line->description);
            $best = $candidates->sortBy(function (JournalLine $l) use ($line, $ref) {
                $theirs = strtolower((string) $l->entry->reference);
                $refHit = $theirs !== '' && str_contains($ref, $theirs) ? 0 : 1;

                return sprintf('%d-%04d-%010d', $refHit, abs($l->entry->entry_date->diffInDays($line->transaction_date, false)), $l->id);
            })->first();

            $this->match($line, $best, $by, audit: false);
            $ledger = $ledger->reject(fn ($l) => $l->id === $best->id);
            $matched++;
        }

        if ($matched) {
            FinanceAuditLog::record('bank.auto_matched', "Auto-matched {$matched} statement lines in {$bank->name}", $bank);
        }

        return $matched;
    }

    public function match(BankStatementLine $line, JournalLine $ledgerLine, ?User $by = null, bool $audit = true): void
    {
        $bank = $line->bankAccount;
        if ($line->status !== BankStatementLine::UNMATCHED) {
            throw ValidationException::withMessages(['match' => 'That statement line is already dealt with.']);
        }
        if ($ledgerLine->account_id !== $bank->account_id || ! in_array($ledgerLine->entry?->status, [JournalEntry::POSTED, JournalEntry::REVERSED], true)) {
            throw ValidationException::withMessages(['match' => 'That ledger line is not a posted entry on this bank account.']);
        }
        if (abs(self::signed($ledgerLine) - (float) $line->amount) >= 0.005) {
            throw ValidationException::withMessages(['match' => 'The amounts differ: book the difference first.']);
        }
        if (BankStatementLine::where('journal_line_id', $ledgerLine->id)->exists()) {
            throw ValidationException::withMessages(['match' => 'That ledger line is already matched.']);
        }

        $line->update(['status' => BankStatementLine::MATCHED, 'journal_line_id' => $ledgerLine->id, 'matched_by' => $by?->id ?? auth()->id(), 'matched_at' => now()]);
        if ($audit) {
            FinanceAuditLog::record('bank.matched', "Matched statement line of {$line->transaction_date->format('d M Y')} (ZMW " . number_format((float) $line->amount, 2) . ") to {$ledgerLine->entry->number}", $line);
        }
    }

    public function unmatch(BankStatementLine $line): void
    {
        $line->update(['status' => BankStatementLine::UNMATCHED, 'journal_line_id' => null, 'matched_by' => null, 'matched_at' => null]);
        FinanceAuditLog::record('bank.unmatched', "Unmatched statement line of {$line->transaction_date->format('d M Y')} (ZMW " . number_format((float) $line->amount, 2) . ')', $line);
    }

    /** Mark a line as not needing the ledger (e.g. an opening-balance row). */
    public function ignore(BankStatementLine $line, bool $ignore = true): void
    {
        if ($line->status === BankStatementLine::MATCHED) {
            throw ValidationException::withMessages(['match' => 'Unmatch the line first.']);
        }
        $line->update(['status' => $ignore ? BankStatementLine::IGNORED : BankStatementLine::UNMATCHED]);
    }

    /**
     * Book a statement line the ledger does not have yet (bank charges, Lenco fees, interest)
     * against an account, and match it.
     */
    public function book(BankStatementLine $line, int $accountId, ?int $costCentreId, string $description, ?User $by = null): JournalEntry
    {
        if ($line->status !== BankStatementLine::UNMATCHED) {
            throw ValidationException::withMessages(['match' => 'That statement line is already dealt with.']);
        }
        $bankAccountId = $line->bankAccount->account_id;
        if ($accountId === $bankAccountId) {
            throw ValidationException::withMessages(['account_id' => 'Choose the other side of the entry, not the bank account itself.']);
        }
        Account::findOrFail($accountId);

        return DB::transaction(function () use ($line, $accountId, $costCentreId, $description, $by, $bankAccountId) {
            $amount = abs((float) $line->amount);
            $in = (float) $line->amount > 0;

            $entry = $this->ledger->post([
                'entry_date' => $line->transaction_date,
                'description' => $description,
                'reference' => $line->reference,
                'source' => $line,
                'source_event' => 'booked',
                'type' => 'auto',
            ], [
                ['account_id' => $bankAccountId, 'debit' => $in ? $amount : 0, 'credit' => $in ? 0 : $amount, 'description' => $line->description],
                ['account_id' => $accountId, 'cost_centre_id' => $costCentreId, 'debit' => $in ? 0 : $amount, 'credit' => $in ? $amount : 0, 'description' => $description],
            ], $by);

            $bankLine = $entry->lines->firstWhere('account_id', $bankAccountId);
            $this->match($line->fresh(), $bankLine, $by, audit: false);
            FinanceAuditLog::record('bank.booked', "Booked {$entry->number} from the statement: {$description}", $line);

            return $entry;
        });
    }

    // ── Reconciliation statement ─────────────────────────────────

    /**
     * Ledger balance, adjusted for items not yet through the bank and bank items not yet in the ledger,
     * against the statement balance.
     *
     * @return array{as_at: Carbon, ledger_balance: float, uncleared_receipts: float, unpresented_payments: float, unrecorded_in: float, unrecorded_out: float, expected_statement: float, statement_balance: ?float, difference: ?float}
     */
    public function summary(BankAccount $bank, ?CarbonInterface $asAt = null, ?float $statementBalance = null): array
    {
        $asAt = Carbon::parse($asAt ?? now())->endOfDay();
        $ledgerBalance = $this->ledger->balance($bank->account, $asAt);

        $open = $this->unmatchedLedgerLines($bank, $asAt);
        $unclearedReceipts = round($open->sum(fn ($l) => max(self::signed($l), 0)), 2);
        $unpresentedPayments = round($open->sum(fn ($l) => max(-self::signed($l), 0)), 2);

        $unrecorded = $bank->statementLines()->where('status', BankStatementLine::UNMATCHED)->whereDate('transaction_date', '<=', $asAt->toDateString())->get();
        $unrecordedIn = round($unrecorded->where('amount', '>', 0)->sum('amount'), 2);
        $unrecordedOut = round(abs($unrecorded->where('amount', '<', 0)->sum('amount')), 2);

        $statementBalance ??= $bank->statementLines()->whereNotNull('balance')->whereDate('transaction_date', '<=', $asAt->toDateString())
            ->orderByDesc('transaction_date')->orderByDesc('id')->value('balance');
        $expected = round($ledgerBalance - $unclearedReceipts + $unpresentedPayments + $unrecordedIn - $unrecordedOut, 2);

        return [
            'as_at' => $asAt,
            'ledger_balance' => $ledgerBalance,
            'uncleared_receipts' => $unclearedReceipts,
            'unpresented_payments' => $unpresentedPayments,
            'unrecorded_in' => $unrecordedIn,
            'unrecorded_out' => $unrecordedOut,
            'expected_statement' => $expected,
            'statement_balance' => $statementBalance !== null ? round((float) $statementBalance, 2) : null,
            'difference' => $statementBalance !== null ? round((float) $statementBalance - $expected, 2) : null,
        ];
    }

    public function signOff(BankAccount $bank, CarbonInterface $asAt, float $statementBalance, ?string $notes = null, ?User $by = null): BankReconciliation
    {
        $s = $this->summary($bank, $asAt, $statementBalance);

        $rec = $bank->reconciliations()->create([
            'statement_date' => $s['as_at']->toDateString(),
            'statement_balance' => $statementBalance,
            'ledger_balance' => $s['ledger_balance'],
            'unpresented_payments' => $s['unpresented_payments'],
            'uncleared_receipts' => $s['uncleared_receipts'],
            'difference' => $s['difference'],
            'reconciled_by' => $by?->id ?? auth()->id(),
            'notes' => $notes,
        ]);
        FinanceAuditLog::record('bank.reconciled', "Reconciled {$bank->name} at {$s['as_at']->format('d M Y')}, difference ZMW " . number_format((float) $s['difference'], 2), $rec);

        return $rec;
    }
}
