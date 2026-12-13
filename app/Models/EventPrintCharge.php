<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A ticket printed at the office, and the print fee taken for it. */
class EventPrintCharge extends Model
{
    public const METHODS = [
        'cash' => 'Cash',
        'bank_deposit' => 'Bank deposit',
        'waived' => 'Waived (no charge)',
    ];

    protected $fillable = ['event_ticket_id', 'amount', 'method', 'received_by'];

    protected $casts = ['amount' => 'decimal:2'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(EventTicket::class, 'event_ticket_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
