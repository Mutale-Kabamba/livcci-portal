<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Board sub-committees (Constitution 11).
 */
class Committee extends Model
{
    protected $fillable = [
        'name', 'slug', 'chairperson', 'terms_of_reference', 'members', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'members' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Committee $committee): void {
            if (blank($committee->slug)) {
                $committee->slug = Str::slug((string) $committee->name);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }
}
