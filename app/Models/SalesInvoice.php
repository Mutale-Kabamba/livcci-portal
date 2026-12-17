<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An invoice for non-membership income. Issuing it posts the income; receipts settle it. */
class SalesInvoice extends Model
{
    public const DRAFT = 'draft';
    public const ISSUED = 'issued';
    public const PART_PAID = 'part_paid';
    public const PAID = 'paid';
    public const VOID = 'void';

    public const STATUSES = [
        self::DRAFT => 'Draft',
        self::ISSUED => 'Issued · unpaid',
        self::PART_PAID => 'Part paid',
        self::PAID => 'Paid',
        self::VOID => 'Void',
    ];

    public const STATUS_COLORS = [
        self::DRAFT => 'gray',
        self::ISSUED => 'warning',
        self::PART_PAID => 'info',
        self::PAID => 'success',
        self::VOID => 'danger',
    ];

    protected $fillable = [
        'number', 'customer_id', 'chamber_event_id', 'issue_date', 'due_date', 'status', 'total', 'amount_paid', 'notes',
        'journal_entry_id', 'created_by', 'issued_at', 'void_reason',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'issued_at' => 'datetime',
    ];

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function balance(): float
    {
        return round((float) $this->total - (float) $this->amount_paid, 2);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [self::ISSUED, self::PART_PAID], true) && $this->due_date?->isPast();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesInvoiceLine::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(SalesReceipt::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
