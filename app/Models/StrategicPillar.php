<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Strategic Plan 2027–2030 pillars plus the cross-cutting objective.
 */
class StrategicPillar extends Model
{
    protected $fillable = [
        'number', 'slug', 'title', 'objective', 'tagline', 'summary', 'hero_image',
        'outcomes', 'focus_areas', 'kpis', 'progress', 'is_cross_cutting', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'outcomes' => 'array',
            'focus_areas' => 'array',
            'kpis' => 'array',
            'is_cross_cutting' => 'boolean',
            'is_active' => 'boolean',
            'progress' => 'integer',
            'number' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('is_cross_cutting')->orderBy('sort')->orderBy('number');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
