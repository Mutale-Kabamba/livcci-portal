<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** One registration / purchase: who booked, how many seats, and how it was paid. */
class EventOrder extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FREE = 'free';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_PENDING => 'Awaiting payment',
        self::STATUS_PAID => 'Paid',
        self::STATUS_FREE => 'Confirmed (free)',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_REFUNDED => 'Refunded',
        self::STATUS_EXPIRED => 'Expired (not paid)',
    ];

    public const METHOD_LENCO = 'lenco';
    public const METHOD_CASH = 'cash';
    public const METHOD_BANK = 'bank_deposit';
    public const METHOD_FREE = 'free';
    /** Chose "pay at the office"; becomes cash or bank_deposit when the front desk takes the money. */
    public const METHOD_OFFICE = 'office';

    public const METHODS = [
        self::METHOD_LENCO => 'Online (Lenco)',
        self::METHOD_CASH => 'Cash at office',
        self::METHOD_BANK => 'Bank deposit',
        self::METHOD_FREE => 'Free',
        self::METHOD_OFFICE => 'Pay at office',
    ];

    public const REFUND_METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'mobile_money' => 'Mobile money',
        'lenco' => 'Lenco reversal',
        'credit' => 'Credit to a future event',
    ];

    protected $fillable = [
        'reference', 'chamber_event_id', 'user_id', 'business_profile_id', 'buyer_name', 'buyer_email', 'buyer_phone',
        'total', 'status', 'payment_method', 'gateway_reference', 'gateway_payload', 'payment_reference',
        'proof_of_payment_path', 'received_by', 'paid_at', 'expires_at', 'receipt_number', 'receipt_path',
        'refund_method', 'refund_note', 'refunded_by', 'refunded_at', 'cancelled_at',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'gateway_payload' => 'array',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'refunded_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public static function newReference(): string
    {
        do {
            $ref = 'EVT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_FREE], true);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->payment_method] ?? ucfirst(str_replace('_', ' ', (string) $this->payment_method));
    }

    /** Link to the buyer's tickets that works without signing in (sent by email). */
    public function ticketsUrl(): string
    {
        return URL::signedRoute('events.order', ['order' => $this->reference]);
    }
}
