<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessPayment extends Model
{
    use HasFactory;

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
