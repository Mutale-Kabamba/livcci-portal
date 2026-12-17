<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A chargeable service or fee (cost-recovery BDS, sponsorship packages, advertising, venue hire). */
class Service extends Model
{
    public const CATEGORIES = [
        'bds' => 'Business development services',
        'training' => 'Training & courses',
        'sponsorship' => 'Sponsorship & exhibition',
        'advertising' => 'Advertising & publications',
        'venue' => 'Venue & equipment hire',
        'other' => 'Other',
    ];

    protected $fillable = ['name', 'category', 'description', 'unit', 'price', 'member_price', 'account_id', 'cost_centre_id', 'is_active'];

    protected $casts = [
        'price' => 'decimal:2',
        'member_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function priceFor(?Customer $customer): float
    {
        return (float) ($customer?->isMemberInGoodStanding() && $this->member_price !== null ? $this->member_price : $this->price);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function costCentre(): BelongsTo
    {
        return $this->belongsTo(CostCentre::class);
    }
}
