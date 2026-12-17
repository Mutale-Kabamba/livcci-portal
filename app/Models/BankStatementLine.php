<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of an imported bank statement; matched to a ledger line when reconciled. */
class BankStatementLine extends Model
{
    public const UNMATCHED = 'unmatched';
    public const MATCHED = 'matched';
    public const IGNORED = 'ignored';

    protected $fillable = [
        'bank_account_id', 'transaction_date', 'description', 'reference', 'amount', 'balance', 'import_batch',
        'fingerprint', 'status', 'journal_line_id', 'matched_by', 'matched_at',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'matched_at' => 'datetime',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function journalLine(): BelongsTo
    {
        return $this->belongsTo(JournalLine::class);
    }
}
