<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A department, event, service line or grant project that income and costs are tracked against. */
class CostCentre extends Model
{
    public const KINDS = [
        'general' => 'General',
        'event' => 'Event',
        'bds' => 'BDS',
        'grant' => 'Grant / project',
    ];

    protected $fillable = ['code', 'name', 'kind', 'chamber_event_id', 'is_active', 'description'];

    protected $casts = ['is_active' => 'boolean'];

    public static function byCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }

    /** Each event gets its own cost centre so its income and costs give an event P&L. */
    public static function forEvent(ChamberEvent $event): self
    {
        return static::firstOrCreate(['chamber_event_id' => $event->id], [
            'code' => 'EVT-' . $event->id,
            'name' => Str::limit((string) $event->title, 120, ''),
            'kind' => 'event',
            'is_active' => true,
        ]);
    }

    public function label(): string
    {
        return $this->code . ' · ' . $this->name;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ChamberEvent::class, 'chamber_event_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
