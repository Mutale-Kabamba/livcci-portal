<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/** An annual operating budget version. Only drafts can be changed. */
class Budget extends Model
{
    public const DRAFT = 'draft';
    public const BOARD_APPROVED = 'board_approved';
    public const AGM_APPROVED = 'agm_approved';
    public const SUPERSEDED = 'superseded';

    public const STATUSES = [
        self::DRAFT => 'Draft (proposed)',
        self::BOARD_APPROVED => 'Board approved',
        self::AGM_APPROVED => 'AGM approved',
        self::SUPERSEDED => 'Superseded',
    ];

    public const STATUS_COLORS = [
        self::DRAFT => 'gray',
        self::BOARD_APPROVED => 'warning',
        self::AGM_APPROVED => 'success',
        self::SUPERSEDED => 'gray',
    ];

    protected $fillable = [
        'year', 'version', 'name', 'status', 'notes', 'created_by', 'board_approved_on', 'board_resolution_ref',
        'agm_approved_on', 'agm_minute_ref', 'revision_of_id',
    ];

    protected $casts = [
        'year' => 'integer',
        'version' => 'integer',
        'board_approved_on' => 'date',
        'agm_approved_on' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Budget $budget): void {
            if (! $budget->isDraft()) {
                throw new RuntimeException('Only draft budgets can be deleted.');
            }
        });
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isApproved(): bool
    {
        return in_array($this->status, [self::BOARD_APPROVED, self::AGM_APPROVED], true);
    }

    /**
     * The budget that applies to a year: the latest approved version (Board or AGM), else the latest draft.
     * A mid-year revision approved by the Board replaces the earlier version until the AGM confirms it.
     */
    public static function currentFor(int $year): ?self
    {
        return static::where('year', $year)->whereIn('status', [self::BOARD_APPROVED, self::AGM_APPROVED])->orderByDesc('version')->first()
            ?? static::where('year', $year)->where('status', self::DRAFT)->orderByDesc('version')->first();
    }

    public function label(): string
    {
        return "{$this->name} (v{$this->version})";
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revisionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revision_of_id');
    }
}
