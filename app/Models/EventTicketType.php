<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTicketType extends Model
{
    public const RESTRICT_MEMBERS = 'members';
    public const RESTRICT_SELECTED = 'selected';
    public const RESTRICT_TIERS = 'tiers';

    public const RESTRICTIONS = [
        self::RESTRICT_MEMBERS => 'Member businesses only',
        self::RESTRICT_SELECTED => 'Selected members only (event rules)',
        self::RESTRICT_TIERS => 'Selected membership tiers only',
    ];

    protected $fillable = [
        'chamber_event_id', 'name', 'description', 'price', 'quantity', 'audience_restriction',
        'eligible_tier_ids', 'sales_start_at', 'sales_end_at', 'sort',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'eligible_tier_ids' => 'array',
        'sales_start_at' => 'datetime',
        'sales_end_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    public function onSale(): bool
    {
        return ($this->sales_start_at === null || $this->sales_start_at->isPast())
            && ($this->sales_end_at === null || $this->sales_end_at->isFuture());
    }

    public function sold(): int
    {
        return $this->tickets()->whereIn('status', [EventTicket::STATUS_VALID, EventTicket::STATUS_RESERVED])->count();
    }

    public function left(): ?int
    {
        return $this->quantity === null ? null : max(0, $this->quantity - $this->sold());
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'Free' : 'K' . number_format((float) $this->price, 2);
    }
}
