<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Elected leadership and secretariat (Constitution 8.1, 10.1, 13).
 */
class BoardMember extends Model
{
    /** Position key => [label, group]. Order defines display order. */
    public const POSITIONS = [
        'president' => ['President', 'Office Bearers'],
        'immediate_past_president' => ['Immediate Past President', 'Office Bearers'],
        'vice_president_admin' => ['Vice President (Administration)', 'Office Bearers'],
        'vice_president_commerce' => ['Vice President (Commerce & Trade)', 'Office Bearers'],
        'treasurer' => ['Treasurer', 'Office Bearers'],
        'council_secretary' => ['Council Secretary', 'Office Bearers'],
        'member_at_large' => ['Member at Large', 'Members at Large'],
        'trustee' => ['Trustee', 'Trustees'],
        'administrative_secretary' => ['Administrative Secretary', 'Secretariat'],
    ];

    protected $fillable = [
        'name', 'position', 'portfolio', 'bio', 'gender', 'contact', 'photo_url',
        'term_start', 'term_end', 'user_id', 'sort', 'is_active', 'is_bank_signatory',
    ];

    protected function casts(): array
    {
        return [
            'term_start' => 'date',
            'term_end' => 'date',
            'contact' => 'array',
            'is_active' => 'boolean',
            'is_bank_signatory' => 'boolean',
        ];
    }

    public static function positionOptions(): array
    {
        return collect(self::POSITIONS)->map(fn (array $p) => $p[0])->all();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        $keys = array_keys(self::POSITIONS);
        $cases = collect($keys)->map(fn ($k, $i) => "WHEN '{$k}' THEN {$i}")->implode(' ');

        return $query->orderByRaw("CASE position {$cases} ELSE 99 END")->orderBy('sort')->orderBy('name');
    }

    public function getPositionLabelAttribute(): string
    {
        return self::POSITIONS[$this->position][0] ?? ucwords(str_replace('_', ' ', (string) $this->position));
    }

    public function getGroupAttribute(): string
    {
        return self::POSITIONS[$this->position][1] ?? 'Office Bearers';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
