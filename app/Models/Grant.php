<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A donor-funded project. Its income and costs are tracked on its own cost centre. */
class Grant extends Model
{
    public const STATUSES = [
        'proposal' => 'Proposal submitted',
        'awarded' => 'Awarded',
        'active' => 'Active',
        'closed' => 'Closed',
        'declined' => 'Declined',
    ];

    public const STATUS_COLORS = [
        'proposal' => 'gray',
        'awarded' => 'info',
        'active' => 'success',
        'closed' => 'gray',
        'declined' => 'danger',
    ];

    protected $fillable = [
        'title', 'donor', 'reference', 'status', 'amount', 'is_restricted', 'admin_fee_rate', 'starts_on', 'ends_on',
        'report_due_on', 'cost_centre_id', 'proposal_path', 'agreement_path', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'admin_fee_rate' => 'decimal:2',
        'is_restricted' => 'boolean',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'report_due_on' => 'date',
    ];

    protected static function booted(): void
    {
        // Every grant gets its own cost centre for its income and spending.
        static::created(function (Grant $grant): void {
            if (! $grant->cost_centre_id) {
                $centre = CostCentre::create([
                    'code' => 'GRT-' . $grant->id,
                    'name' => \Illuminate\Support\Str::limit($grant->donor . ': ' . $grant->title, 120, ''),
                    'kind' => 'grant',
                    'is_active' => true,
                ]);
                $grant->forceFill(['cost_centre_id' => $centre->id])->saveQuietly();
            }
        });
    }

    public function costCentre(): BelongsTo
    {
        return $this->belongsTo(CostCentre::class);
    }

    public function budgetLines(): HasMany
    {
        return $this->hasMany(GrantBudgetLine::class)->orderBy('sort');
    }
}
