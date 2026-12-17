<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Someone the Chamber pays: a supplier, staff member, board member or other. */
class Payee extends Model
{
    public const KINDS = [
        'supplier' => 'Supplier',
        'staff' => 'Staff',
        'board' => 'Board member',
        'other' => 'Other',
    ];

    protected $fillable = [
        'name', 'kind', 'tpin', 'phone', 'email', 'bank_name', 'bank_account_number', 'bank_branch',
        'mobile_money_number', 'default_account_id', 'is_active', 'notes',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_account_id');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(PaymentVoucher::class);
    }
}
