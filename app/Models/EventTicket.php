<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** One seat for one named person. Its QR code (qr_token) is what gets scanned at the door. */
class EventTicket extends Model
{
    /** Held while the order waits for payment; counts against capacity. */
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_VALID = 'valid';
    public const STATUS_WAITLISTED = 'waitlisted';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_RESERVED => 'Awaiting payment',
        self::STATUS_VALID => 'Valid',
        self::STATUS_WAITLISTED => 'Waitlisted',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $fillable = [
        'event_order_id', 'chamber_event_id', 'event_ticket_type_id', 'attendee_name', 'attendee_email',
        'attendee_phone', 'price', 'code', 'qr_token', 'status', 'checked_in_at', 'checked_in_by', 'transferred_from',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'checked_in_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (EventTicket $ticket): void {
            $ticket->code ??= static::newCode();
            $ticket->qr_token ??= static::newToken();
        });
    }

    /** Short code people can read out or type at the door (no 0/O/1/I confusion). */
    public static function newCode(): string
    {
        do {
            $code = collect(range(1, 8))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->join('');
            $code = substr($code, 0, 4) . '-' . substr($code, 4);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(EventOrder::class, 'event_order_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(EventTicketType::class, 'event_ticket_type_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function printCharges(): HasMany
    {
        return $this->hasMany(EventPrintCharge::class);
    }

    public function isValid(): bool
    {
        return $this->status === self::STATUS_VALID;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function verifyUrl(): string
    {
        return route('events.ticket.verify', $this->qr_token);
    }
}
