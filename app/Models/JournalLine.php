<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class JournalLine extends Model
{
    protected $fillable = ['journal_entry_id', 'account_id', 'cost_centre_id', 'business_profile_id', 'description', 'debit', 'credit'];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        $guard = function (JournalLine $line): void {
            $status = JournalEntry::whereKey($line->journal_entry_id)->value('status');
            if ($status && $status !== JournalEntry::DRAFT) {
                throw new RuntimeException('Lines of a posted journal entry cannot be changed.');
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function costCentre(): BelongsTo
    {
        return $this->belongsTo(CostCentre::class);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }
}
