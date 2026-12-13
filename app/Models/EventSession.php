<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One item on an event's agenda. */
class EventSession extends Model
{
    protected $fillable = ['chamber_event_id', 'starts_at', 'ends_at', 'title', 'speaker', 'location', 'description', 'sort'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }
}
