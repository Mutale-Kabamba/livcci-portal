<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Value-based membership tier (Constitution 1.2, 7.1, 16.2.2).
 * The single source of truth for annual subscription amounts.
 */
class MembershipTier extends Model
{
    public const CLASS_CHAMBER = 'chamber';
    public const CLASS_ASSOCIATE = 'associate_affiliate';
    public const CLASS_HONORARY = 'honorary';

    public const CLASSES = [
        self::CLASS_CHAMBER => 'Chamber Member',
        self::CLASS_ASSOCIATE => 'Associate & Affiliate Member',
        self::CLASS_HONORARY => 'Honorary Member',
    ];

    protected $fillable = [
        'class', 'code', 'name', 'description', 'employee_band', 'min_employees', 'max_employees',
        'annual_fee', 'benefits', 'has_voting_rights', 'board_eligible', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'annual_fee' => 'decimal:2',
            'benefits' => 'array',
            'has_voting_rights' => 'boolean',
            'board_eligible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort');
    }

    public function businessProfiles()
    {
        return $this->hasMany(BusinessProfile::class);
    }

    public function getClassLabelAttribute(): string
    {
        return self::CLASSES[$this->class] ?? ucfirst((string) $this->class);
    }

    /**
     * Label shown in application forms, e.g. "Category A: Up to 10 employees".
     */
    public function getOptionLabelAttribute(): string
    {
        return $this->employee_band ? "{$this->name}: {$this->employee_band}" : $this->name;
    }

    /**
     * Resolve a tier from a stored/submitted category string ("Category A: ...", "A", tier code or id).
     */
    public static function resolve(?string $value): ?self
    {
        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (ctype_digit($value)) {
            return static::find((int) $value);
        }

        if ($tier = static::where('code', $value)->first()) {
            return $tier;
        }

        if (preg_match('/category\s+([a-z])\b/i', $value, $m)) {
            return static::where('code', 'chamber-' . strtolower($m[1]))->first();
        }

        $lower = strtolower($value);
        if (str_contains($lower, 'associate') || str_contains($lower, 'affiliate') || str_contains($lower, 'cooperative')) {
            return static::where('class', self::CLASS_ASSOCIATE)->orderBy('sort')->first();
        }
        if (str_contains($lower, 'honorary')) {
            return static::where('class', self::CLASS_HONORARY)->orderBy('sort')->first();
        }

        return null;
    }

    /**
     * Pick the chamber tier whose employee band contains the given head count.
     */
    public static function forEmployeeCount(?int $employees): ?self
    {
        if ($employees === null) {
            return null;
        }

        return static::active()
            ->where('class', self::CLASS_CHAMBER)
            ->where(fn ($q) => $q->whereNull('min_employees')->orWhere('min_employees', '<=', $employees))
            ->where(fn ($q) => $q->whereNull('max_employees')->orWhere('max_employees', '>=', $employees))
            ->first();
    }

    /**
     * Resolve the tier for an application from its category, falling back to employee count,
     * then member type, then the smallest chamber tier.
     */
    public static function forApplication(?string $category, ?string $memberType = null, ?int $employees = null): ?self
    {
        return static::resolve($category)
            ?? static::forEmployeeCount($employees)
            ?? static::resolve($memberType)
            ?? static::active()->where('class', self::CLASS_CHAMBER)->first();
    }

    /**
     * Fee for a member's joining year. Per the application terms, members joining Jan–June are
     * invoiced the full 12 months; members joining on or after 1 July are invoiced 50%.
     */
    public function firstYearFee(?\Carbon\CarbonInterface $joinedOn = null): float
    {
        $joinedOn ??= now();
        $fee = (float) $this->annual_fee;

        return round($joinedOn->month >= 7 ? $fee * 0.5 : $fee, 2);
    }
}
