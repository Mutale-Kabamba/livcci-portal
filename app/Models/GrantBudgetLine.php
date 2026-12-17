<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrantBudgetLine extends Model
{
    protected $fillable = ['grant_id', 'account_id', 'description', 'amount', 'sort'];

    protected $casts = ['amount' => 'decimal:2'];

    public function grant(): BelongsTo
    {
        return $this->belongsTo(Grant::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
