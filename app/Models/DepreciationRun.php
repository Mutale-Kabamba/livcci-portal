<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One depreciation posting covering every asset in use up to a month end. */
class DepreciationRun extends Model
{
    protected $fillable = ['period_end', 'total', 'journal_entry_id', 'created_by'];

    protected $casts = ['period_end' => 'date', 'total' => 'decimal:2'];

    public function charges(): HasMany
    {
        return $this->hasMany(DepreciationCharge::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
