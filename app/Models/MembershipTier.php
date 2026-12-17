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
        self::CLASS_ASSOCIATE => 'Institutional Affiliate',
        self::CLASS_HONORARY => 'Honorary Member',
    ];

    /**
     * Membership types selectable by applicants (Honorary is conferred at the AGM).
     *
     * @return array<string, string>
     */
    public static function applicationClasses(): array
    {
        return [
            self::CLASS_CHAMBER => self::CLASSES[self::CLASS_CHAMBER],
            self::CLASS_ASSOCIATE => self::CLASSES[self::CLASS_ASSOCIATE],
        ];
    }

    /**
     * Map a membership type label, class key, or legacy value ("Corporate", "Ordinary",
     * "Associate", "Cooperative") to a canonical tier class key.
     */
    public static function classForMemberType(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $lower = strtolower(trim($value));

        return match (true) {
            $lower === self::CLASS_CHAMBER || str_contains($lower, 'chamber') || in_array($lower, ['corporate', 'ordinary', 'cooperative', 'business'], true) => self::CLASS_CHAMBER,
            $lower === self::CLASS_ASSOCIATE || str_contains($lower, 'institutional') || str_contains($lower, 'affiliate') || $lower === 'associate' => self::CLASS_ASSOCIATE,
            $lower === self::CLASS_HONORARY || str_contains($lower, 'honorary') => self::CLASS_HONORARY,
            default => null,
        };
    }

    public const PLACEMENT_STANDARD = 'standard';
    public const PLACEMENT_FEATURED = 'featured';
    public const PLACEMENT_ANCHOR = 'anchor';
    public const PLACEMENT_PARTNER = 'partner';

    public const DIRECTORY_PLACEMENTS = [
        self::PLACEMENT_STANDARD => 'Standard listing',
        self::PLACEMENT_FEATURED => 'Featured listing',
        self::PLACEMENT_ANCHOR => 'Anchor / Premier listing',
        self::PLACEMENT_PARTNER => 'Partner / Institutional listing',
    ];

    public const FEATURES = [
        'self_service_portal' => 'Self-service member portal',
        'skills_clinics' => 'Entry-level skills clinics & micro-credentialing',
        'general_networking' => 'General networking & community forums',
        'compliance_clinics' => 'Compliance clinics & tax desk advisory',
        'local_clusters' => 'Local sector cluster access',
        'msme_expo_subsidy' => 'Subsidized MSME EXPO booths',
        'bds_baseline' => 'Baseline BDS & digital readiness toolkits',
        'micro_loan_desk' => 'Pooled micro-loan eligibility desk',
        'bds_commercial' => 'Commercial BDS (bankable proposals & trade readiness)',
        'b2b_matchmaking' => 'B2B matchmaking & cross-border supplier links',
        'committee_priority' => 'Prioritized sub-committee seats',
        'climate_tech_grants' => 'Climate-resilience & tech adoption grants',
        'directory_featured' => 'Featured directory listing',
        'directory_anchor' => 'Anchor / Premier directory placement',
        'ppd_roundtables' => 'Quarterly Ministerial PPD roundtables',
        'supplier_diversity' => 'Corporate-MSME supplier diversity & JV matching',
        'premier_sponsorships' => 'Premier event sponsorship packages',
        'vip_concierge' => 'Dedicated account manager & VIP concierge',
        'cluster_cohost' => 'Joint sector cluster co-hosting',
        'comanaged_grants' => 'Co-managed grant projects & partner initiatives',
        'joint_advocacy' => 'Combined regulatory policy advocacy',
        'joint_research' => 'Joint research & position papers',
    ];

    protected $fillable = [
        'class', 'code', 'name', 'description', 'employee_band', 'min_employees', 'max_employees',
        'annual_fee', 'benefits', 'has_voting_rights', 'board_eligible',
        'max_event_delegates', 'max_active_opportunities', 'max_business_profiles', 'directory_placement', 'features',
        'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'annual_fee' => 'decimal:2',
            'benefits' => 'array',
            'features' => 'array',
            'has_voting_rights' => 'boolean',
            'board_eligible' => 'boolean',
            'max_event_delegates' => 'integer',
            'max_active_opportunities' => 'integer',
            'max_business_profiles' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, (array) ($this->features ?? []), true);
    }

    public function directorySortRank(): int
    {
        return match ($this->directory_placement) {
            self::PLACEMENT_ANCHOR => 1,
            self::PLACEMENT_FEATURED => 2,
            self::PLACEMENT_PARTNER => 3,
            default => 4,
        };
    }

    public function getDirectoryPlacementLabelAttribute(): string
    {
        return self::DIRECTORY_PLACEMENTS[$this->directory_placement] ?? 'Standard listing';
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
     * Resolve a tier from a stored/submitted category string ("Tier 1: ...", "tier-1",
     * legacy "Category A: ...", "chamber-a", tier code, name, or id).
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

        if ($tier = static::where('name', $value)->first()) {
            return $tier;
        }

        if (preg_match('/tier\s*([0-4])\b/i', $value, $m)) {
            if ($tier = static::where('code', 'tier-' . $m[1])->first()) {
                return $tier;
            }
        }

        // Legacy Category A–D / chamber-a..d fallback
        $legacyMap = [
            'a' => 'tier-1',
            'b' => 'tier-2',
            'c' => 'tier-2',
            'd' => 'tier-3',
        ];
        if (preg_match('/(?:category\s+|chamber-)([a-d])\b/i', $value, $m)) {
            $letter = strtolower($m[1]);
            if ($tier = static::where('code', 'chamber-' . $letter)->where('is_active', true)->first()) {
                return $tier;
            }
            if ($tier = static::where('code', $legacyMap[$letter])->first()) {
                return $tier;
            }
        }

        $lower = strtolower($value);
        if (str_contains($lower, 'institutional') || str_contains($lower, 'affiliate')) {
            return static::active()->where('class', self::CLASS_ASSOCIATE)->first()
                ?? static::where('class', self::CLASS_ASSOCIATE)->orderBy('sort')->first();
        }
        if (str_contains($lower, 'associate') && ! str_contains($lower, 'tier 0')) {
            return static::active()->where('class', self::CLASS_ASSOCIATE)->first()
                ?? static::where('code', 'tier-0')->first();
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
