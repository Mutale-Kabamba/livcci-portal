<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A bank, mobile-money or cash account, tied to its ledger account. */
class BankAccount extends Model
{
    public const KINDS = [
        'bank' => 'Bank account',
        'mobile' => 'Mobile money / Lenco',
        'cash' => 'Cash',
    ];

    protected $fillable = ['name', 'account_id', 'kind', 'bank_name', 'account_number', 'branch', 'currency', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function statementLines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class);
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(BankReconciliation::class);
    }

    /** The account printed on invoices as "how to pay": the first active bank account with a number. */
    public static function forInvoices(): ?self
    {
        return static::where('is_active', true)->where('kind', 'bank')->whereNotNull('account_number')->orderBy('id')->first();
    }

    public function label(): string
    {
        return $this->name . ($this->account_number ? ' (' . $this->account_number . ')' : '');
    }
}
