<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A request to pay someone. Draft → approved → paid (released under two signatures, which posts it to
 * the books). Drafts and approved vouchers can be cancelled; paid ones can only be voided (reversed).
 */
class PaymentVoucher extends Model
{
    public const DRAFT = 'draft';
    public const APPROVED = 'approved';
    public const PAID = 'paid';
    public const CANCELLED = 'cancelled';
    public const VOID = 'void';

    public const STATUSES = [
        self::DRAFT => 'Draft',
        self::APPROVED => 'Approved · awaiting release',
        self::PAID => 'Paid',
        self::CANCELLED => 'Cancelled',
        self::VOID => 'Void (reversed)',
    ];

    public const STATUS_COLORS = [
        self::DRAFT => 'gray',
        self::APPROVED => 'warning',
        self::PAID => 'success',
        self::CANCELLED => 'gray',
        self::VOID => 'danger',
    ];

    public const METHODS = [
        'cheque' => 'Cheque',
        'eft' => 'Bank transfer (EFT)',
        'mobile_money' => 'Mobile money',
        'cash' => 'Cash',
    ];

    protected $fillable = [
        'number', 'voucher_date', 'payee_id', 'bank_account_id', 'description', 'amount', 'status', 'payee_invoice_ref',
        'supporting_document_path', 'board_resolution_ref', 'prepared_by', 'approved_by', 'approved_at',
        'payment_method', 'payment_reference', 'paid_on', 'signatory_one_id', 'signatory_two_id', 'released_by', 'released_at',
        'journal_entry_id', 'status_reason',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'paid_on' => 'date',
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PaymentVoucherLine::class);
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(Payee::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function signatoryOne(): BelongsTo
    {
        return $this->belongsTo(BoardMember::class, 'signatory_one_id');
    }

    public function signatoryTwo(): BelongsTo
    {
        return $this->belongsTo(BoardMember::class, 'signatory_two_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
