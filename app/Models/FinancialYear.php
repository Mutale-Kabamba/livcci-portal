<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** A financial year, January to December. Closed and audited years accept no postings. */
class FinancialYear extends Model
{
    public const OPEN = 'open';
    public const CLOSED = 'closed';
    public const AUDITED = 'audited';

    public const STATUSES = [
        self::OPEN => 'Open',
        self::CLOSED => 'Closed',
        self::AUDITED => 'Audited',
    ];

    protected $fillable = ['year', 'starts_on', 'ends_on', 'status', 'closed_by', 'closed_at', 'notes'];

    protected $casts = [
        'year' => 'integer',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'closed_at' => 'datetime',
    ];

    /** The year a date falls in, created (open) if it does not exist yet. */
    public static function forDate(CarbonInterface|string $date): self
    {
        $year = Carbon::parse($date)->year;

        return static::firstOrCreate(['year' => $year], [
            'starts_on' => Carbon::create($year, 1, 1)->toDateString(),
            'ends_on' => Carbon::create($year, 12, 31)->toDateString(),
            'status' => self::OPEN,
        ]);
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    public function label(): string
    {
        return 'FY ' . $this->year;
    }

    public function entries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
