<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/** An entry in the asset register: property, furniture, equipment and vehicles the Chamber owns. */
class FixedAsset extends Model
{
    public const ACTIVE = 'active';
    public const DISPOSED = 'disposed';
    public const WRITTEN_OFF = 'written_off';

    public const STATUSES = [
        self::ACTIVE => 'In use',
        self::DISPOSED => 'Sold / disposed',
        self::WRITTEN_OFF => 'Written off',
    ];

    /** category => [label, default method, default life in years, default reducing-balance rate %] */
    public const CATEGORIES = [
        'land' => ['Land', 'none', null, null],
        'buildings' => ['Buildings', 'straight_line', 40, null],
        'furniture' => ['Furniture & fittings', 'straight_line', 10, null],
        'office_equipment' => ['Office equipment', 'straight_line', 5, null],
        'computers' => ['Computers & IT equipment', 'straight_line', 3, null],
        'vehicles' => ['Motor vehicles', 'reducing_balance', null, 25],
        'event_equipment' => ['Event equipment (tents, PA, banners)', 'straight_line', 5, null],
        'other' => ['Other', 'straight_line', 5, null],
    ];

    public const METHODS = [
        'straight_line' => 'Straight line',
        'reducing_balance' => 'Reducing balance',
        'none' => 'Not depreciated (e.g. land)',
    ];

    public const SOURCES = [
        'existing' => 'Already in the books (bought on a payment voucher or journal to account 1500)',
        'bank' => 'Paid now from a bank or cash account',
        'payables' => 'Bought on credit (owed to the supplier)',
        'opening' => 'Owned before the books started (opening balance)',
    ];

    /** Fields that would put the register out of step with the books once anything is posted. */
    public const LOCKED_WHEN_POSTED = ['cost', 'acquired_on', 'acquisition_source', 'bank_account_id', 'opening_date', 'opening_accumulated_depreciation'];

    protected $fillable = [
        'tag', 'name', 'category', 'description', 'serial_number', 'supplier', 'location', 'custodian',
        'acquired_on', 'cost', 'residual_value', 'method', 'useful_life_years', 'rate',
        'acquisition_source', 'bank_account_id', 'opening_date', 'opening_accumulated_depreciation', 'acquisition_journal_entry_id',
        'cost_centre_id', 'grant_id', 'insurer', 'policy_number', 'insured_value', 'insurance_expires_on',
        'status', 'disposed_on', 'disposal_proceeds', 'disposal_reason', 'disposal_journal_entry_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'acquired_on' => 'date',
        'opening_date' => 'date',
        'insurance_expires_on' => 'date',
        'disposed_on' => 'date',
        'cost' => 'decimal:2',
        'residual_value' => 'decimal:2',
        'useful_life_years' => 'decimal:2',
        'rate' => 'decimal:2',
        'opening_accumulated_depreciation' => 'decimal:2',
        'insured_value' => 'decimal:2',
        'disposal_proceeds' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (FixedAsset $asset) {
            $asset->tag ??= static::nextTag();
        });

        static::updating(function (FixedAsset $asset) {
            if ($asset->isPosted() && $asset->isDirty(self::LOCKED_WHEN_POSTED)) {
                throw new RuntimeException('Cost, purchase date and funding are locked once the asset is in the books. Dispose of it or correct it with a journal.');
            }
        });

        static::deleting(function (FixedAsset $asset) {
            if ($asset->isPosted()) {
                throw new RuntimeException('An asset with postings cannot be deleted; dispose of it or write it off instead.');
            }
        });
    }

    public static function nextTag(): string
    {
        $last = static::where('tag', 'like', 'FA-%')->orderByDesc('id')->value('tag');
        $n = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'FA-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(DepreciationCharge::class)->orderBy('period_end');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function costCentre(): BelongsTo
    {
        return $this->belongsTo(CostCentre::class);
    }

    public function grant(): BelongsTo
    {
        return $this->belongsTo(Grant::class);
    }

    public function acquisitionEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'acquisition_journal_entry_id');
    }

    public function disposalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'disposal_journal_entry_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::ACTIVE);
    }

    /** Active assets whose insurance has lapsed or lapses within the given days. */
    public function scopeInsuranceDue(Builder $query, int $days = 30): Builder
    {
        return $query->active()->whereNotNull('insurance_expires_on')
            ->where('insurance_expires_on', '<', now()->addDays($days + 1)->toDateString());
    }

    public function isPosted(): bool
    {
        return $this->getOriginal('acquisition_journal_entry_id') !== null
            || $this->getOriginal('disposal_journal_entry_id') !== null
            || ($this->exists && $this->charges()->exists());
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category][0] ?? ucfirst((string) $this->category);
    }

    public function depreciationCharged(): float
    {
        return round((float) $this->charges()->sum('amount'), 2);
    }

    public function accumulatedDepreciation(): float
    {
        return round((float) $this->opening_accumulated_depreciation + $this->depreciationCharged(), 2);
    }

    public function bookValue(): float
    {
        return round((float) $this->cost - $this->accumulatedDepreciation(), 2);
    }

    public function insuranceState(): ?string
    {
        if (! $this->insurance_expires_on || $this->status !== self::ACTIVE) {
            return null;
        }
        if ($this->insurance_expires_on->isPast() && ! $this->insurance_expires_on->isToday()) {
            return 'expired';
        }

        return $this->insurance_expires_on->lte(now()->addDays(30)) ? 'due' : 'ok';
    }
}
