<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use RuntimeException;

/**
 * A journal voucher. Drafts can be edited; once posted an entry is part of the books and is
 * never edited or deleted, only reversed by another entry.
 */
class JournalEntry extends Model
{
    public const DRAFT = 'draft';
    public const POSTED = 'posted';
    public const REVERSED = 'reversed';

    public const STATUSES = [
        self::DRAFT => 'Draft',
        self::POSTED => 'Posted',
        self::REVERSED => 'Reversed',
    ];

    public const STATUS_COLORS = [
        self::DRAFT => 'gray',
        self::POSTED => 'success',
        self::REVERSED => 'danger',
    ];

    public const TYPES = [
        'auto' => 'Automatic',
        'manual' => 'Manual journal',
        'opening' => 'Opening balances',
        'adjustment' => 'Adjustment',
        'reversal' => 'Reversal',
    ];

    /** Types a person can choose when writing a journal by hand. */
    public const MANUAL_TYPES = ['manual', 'opening', 'adjustment'];

    protected $fillable = [
        'number', 'entry_date', 'financial_year_id', 'type', 'status', 'description', 'reference',
        'source_type', 'source_id', 'source_event', 'reversal_of_id', 'reversed_by_id',
        'created_by', 'posted_by', 'posted_at',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'posted_at' => 'datetime',
    ];

    /** Only these may change on a posted entry (to mark it reversed). */
    private const MUTABLE_WHEN_POSTED = ['status', 'reversed_by_id', 'updated_at'];

    protected static function booted(): void
    {
        static::updating(function (JournalEntry $entry): void {
            if ($entry->getOriginal('status') === self::DRAFT) {
                return;
            }
            $changed = array_diff(array_keys($entry->getDirty()), self::MUTABLE_WHEN_POSTED);
            if ($changed || ($entry->isDirty('status') && $entry->status !== self::REVERSED)) {
                throw new RuntimeException('A posted journal entry cannot be changed. Reverse it instead.');
            }
        });

        static::deleting(function (JournalEntry $entry): void {
            if ($entry->status !== self::DRAFT) {
                throw new RuntimeException('A posted journal entry cannot be deleted. Reverse it instead.');
            }
        });
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isPosted(): bool
    {
        return $this->status === self::POSTED;
    }

    public function totalDebit(): float
    {
        return round((float) $this->lines->sum('debit'), 2);
    }

    public function totalCredit(): float
    {
        return round((float) $this->lines->sum('credit'), 2);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_by_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /** Short description of what an automatic entry came from, e.g. "Invoice INV-2027-004". */
    public function sourceLabel(): ?string
    {
        $source = $this->source;

        return match (true) {
            $source instanceof Invoice => 'Invoice ' . $source->invoice_number,
            $source instanceof BusinessPayment => 'Payment ' . $source->receipt_number,
            $source instanceof EventOrder => 'Event order ' . $source->reference,
            $source instanceof EventPrintCharge => 'Ticket print fee #' . $source->id,
            $source instanceof PaymentVoucher => 'Payment voucher ' . $source->number,
            $source instanceof SalesInvoice => 'Sales invoice ' . $source->number,
            $source instanceof SalesReceipt => 'Receipt ' . $source->number,
            $source instanceof Grant => 'Grant: ' . $source->title,
            $source instanceof FixedAsset => 'Asset ' . $source->tag . ' ' . $source->name,
            $source instanceof DepreciationRun => 'Depreciation to ' . $source->period_end?->format('d M Y'),
            $source instanceof BusinessProfile => 'Arrears written off: ' . $source->company_name,
            $source instanceof BankStatementLine => 'Bank statement line of ' . $source->transaction_date?->format('d M Y'),
            default => null,
        };
    }
}
