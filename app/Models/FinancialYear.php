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

    /** Auditor's opinion (ISA 700/705). */
    public const OPINIONS = [
        'unmodified' => 'Unmodified (clean)',
        'qualified' => 'Qualified',
        'adverse' => 'Adverse',
        'disclaimer' => 'Disclaimer of opinion',
    ];

    protected $fillable = [
        'year', 'starts_on', 'ends_on', 'status', 'closed_by', 'closed_at', 'notes', 'closing_snapshot',
        'auditor_name', 'audit_opinion', 'audit_signed_on', 'audit_report_path', 'audited_statements_path', 'audited_by', 'audited_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'closed_at' => 'datetime',
        'closing_snapshot' => 'array',
        'audit_signed_on' => 'date',
        'audited_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (FinancialYear $year) {
            if ($year->getOriginal('status') === self::AUDITED && $year->isDirty('status')) {
                throw new \RuntimeException('An audited year cannot be reopened. Book any correction in the current year.');
            }
        });
    }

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

    public function treasurerReport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TreasurerReport::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audited_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
