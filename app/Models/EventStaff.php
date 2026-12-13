<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user given work on one event: running it, taking payments at the desk, or scanning tickets at the door. */
class EventStaff extends Model
{
    public const MANAGER = 'manager';
    public const FRONT_DESK = 'front_desk';
    public const CHECK_IN = 'check_in';

    public const ROLES = [
        self::MANAGER => 'Event manager',
        self::FRONT_DESK => 'Front desk (payments & check-in)',
        self::CHECK_IN => 'Check-in only',
    ];

    protected $table = 'event_staff';

    protected $fillable = ['chamber_event_id', 'user_id', 'role'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
