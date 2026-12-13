<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone who told the chamber they plan to attend a partner's event. */
class EventInterest extends Model
{
    protected $fillable = ['chamber_event_id', 'user_id', 'name', 'email', 'phone', 'organisation', 'reminded_at'];

    protected $casts = ['reminded_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }
}
