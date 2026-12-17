<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class BudgetLine extends Model
{
    public const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    protected $fillable = ['budget_id', 'account_id', 'cost_centre_id', 'strategic_pillar_id', 'description', 'amount', 'monthly'];

    protected $casts = [
        'amount' => 'decimal:2',
        'monthly' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (BudgetLine $line): void {
            $line->guardDraft();
            $line->monthly = self::normaliseMonthly($line->monthly, (float) $line->amount);
            $line->amount = round(array_sum($line->monthly), 2);
        });
        static::deleting(fn (BudgetLine $line) => $line->guardDraft());
    }

    private function guardDraft(): void
    {
        $status = Budget::whereKey($this->budget_id)->value('status');
        if ($status && $status !== Budget::DRAFT) {
            throw new RuntimeException('An approved budget cannot be changed. Make a revision instead.');
        }
    }

    /**
     * Twelve monthly amounts. With none given (or all zero) the annual amount is spread evenly,
     * the rounding difference going to December.
     */
    public static function normaliseMonthly(?array $monthly, float $annual): array
    {
        $values = array_map(fn ($v) => round((float) $v, 2), array_values(array_pad(array_slice($monthly ?? [], 0, 12), 12, 0)));
        if (array_sum($values) != 0.0) {
            return $values;
        }

        $each = floor($annual / 12 * 100) / 100;
        $values = array_fill(0, 12, $each);
        $values[11] = round($annual - $each * 11, 2);

        return $values;
    }

    /** Budget from January to the given month (inclusive). */
    public function toMonth(int $month): float
    {
        return round(array_sum(array_slice($this->monthly ?? [], 0, max(0, min(12, $month)))), 2);
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function costCentre(): BelongsTo
    {
        return $this->belongsTo(CostCentre::class);
    }

    public function pillar(): BelongsTo
    {
        return $this->belongsTo(StrategicPillar::class, 'strategic_pillar_id');
    }
}
