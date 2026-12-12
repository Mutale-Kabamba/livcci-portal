<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessPayment extends Model
{
    use HasFactory;

    /** Status labels shown to admins and members. */
    public const STATUSES = [
        'initiated' => 'Online · confirming',
        'pending_verification' => 'Awaiting approval',
        'verified' => 'Approved',
        'rejected' => 'Not approved',
        'failed' => 'Not completed',
    ];

    public const STATUS_COLORS = [
        'initiated' => 'info',
        'pending_verification' => 'warning',
        'verified' => 'success',
        'rejected' => 'danger',
        'failed' => 'gray',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /** Disk holding the receipt PDF: private 'local' (new) or 'public' (receipts made before they were moved). */
    public function receiptDisk(): ?string
    {
        if (blank($this->receipt_pdf_path)) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($this->receipt_pdf_path)) {
                return $disk;
            }
        }

        return null;
    }

    /** Official receipt number, e.g. RCP-2026-00008. */
    public function getReceiptNumberAttribute(): string
    {
        $year = ($this->verified_at ?? $this->payment_date ?? $this->created_at ?? now())->format('Y');

        return 'RCP-' . $year . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Transaction details Lenco returned when it confirmed the payment (empty for manual payments).
     *
     * @return array{channel: ?string, provider: ?string, account: ?string, account_name: ?string, lenco_reference: ?string, transaction_id: ?string, completed_at: ?\Illuminate\Support\Carbon, fee: ?float, fee_bearer: ?string}
     */
    public function gatewayDetails(): array
    {
        $payload = is_array($this->gateway_payload) ? $this->gateway_payload : [];
        $data = $payload['data'] ?? $payload;
        $data = is_array($data) ? $data : [];
        $momo = is_array($data['mobileMoneyDetails'] ?? null) ? $data['mobileMoneyDetails'] : [];
        $card = is_array($data['cardDetails'] ?? null) ? $data['cardDetails'] : [];

        $mask = function (?string $phone): ?string {
            $digits = preg_replace('/\D/', '', (string) $phone);

            return strlen($digits) >= 7 ? substr($digits, 0, 3) . str_repeat('•', strlen($digits) - 6) . substr($digits, -3) : null;
        };

        $type = $data['type'] ?? null;

        return [
            'channel' => match ($type) {
                'mobile-money' => 'Mobile Money',
                'card' => 'Card',
                'bank-account' => 'Bank account',
                default => $this->gateway === 'lenco' ? ($this->payment_method ?: 'Online') : null,
            },
            'provider' => $momo['operator'] ?? ($card['cardType'] ?? null) ? strtoupper((string) ($momo['operator'] ?? $card['cardType'])) : null,
            'account' => $momo ? $mask($momo['phone'] ?? null) : (filled($card['last4'] ?? null) ? '•••• ' . $card['last4'] : null),
            'account_name' => $momo['accountName'] ?? (trim(($card['firstName'] ?? '') . ' ' . ($card['lastName'] ?? '')) ?: null),
            'lenco_reference' => $data['lencoReference'] ?? null,
            'transaction_id' => $momo['operatorTransactionId'] ?? ($data['id'] ?? null),
            'completed_at' => filled($data['completedAt'] ?? null) ? \Illuminate\Support\Carbon::parse($data['completedAt']) : null,
            'fee' => isset($data['fee']) && $data['fee'] !== null ? (float) $data['fee'] : null,
            'fee_bearer' => $data['bearer'] ?? null,
        ];
    }

    /** Approved payments are part of the books: change them only through settlement, never by editing. */
    public function isLocked(): bool
    {
        return $this->status === 'verified';
    }

    protected $fillable = [
        'profile_id',
        'invoice_id',
        'amount',
        'payment_method',
        'gateway',
        'gateway_reference',
        'status',
        'reference',
        'reference_number',
        'receipt_pdf_path',
        'proof_of_payment_path',
        'gateway_payload',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'verified_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'profile_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
