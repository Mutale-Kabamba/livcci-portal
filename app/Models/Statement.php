<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message shown in the home page "Voices" slider: from a Chamber leader or a member. */
class Statement extends Model
{
    public const KIND_LEADER = 'leader';
    public const KIND_MEMBER = 'member';

    public const KINDS = [
        self::KIND_LEADER => 'Chamber leader',
        self::KIND_MEMBER => 'Member',
    ];

    protected $fillable = [
        'kind', 'heading', 'greeting', 'message', 'name', 'role', 'organisation', 'photo_path',
        'board_member_id', 'business_profile_id', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function boardMember(): BelongsTo
    {
        return $this->belongsTo(BoardMember::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderByRaw("CASE WHEN kind = 'leader' THEN 0 ELSE 1 END")
            ->orderBy('sort')
            ->orderBy('id');
    }

    /** Public data for the home page. Falls back to the linked board member / business. */
    public function present(): array
    {
        $business = $this->business;
        $leader = $this->boardMember;

        $photo = $this->photo_path
            ?: $leader?->photo_url
            ?: $business?->logo_url;

        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'heading' => $this->heading,
            'greeting' => $this->greeting,
            'paragraphs' => collect(preg_split('/\R\s*\R/', trim((string) $this->message)))
                ->map(fn ($p) => trim($p))->filter()->values()->all(),
            'name' => $this->name ?: $leader?->name,
            'role' => $this->role ?: ($leader ? $leader->position_label . ' – LivCCI' : null),
            'organisation' => $this->organisation ?: $business?->company_name,
            'business_slug' => $business?->is_active ? $business->slug : null,
            'photo' => static::publicUrl($photo),
            'photo_is_logo' => ! $this->photo_path && ! $leader?->photo_url && (bool) $business?->logo_url,
        ];
    }

    private static function publicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
            return $path;
        }

        return '/storage/' . ltrim($path, '/');
    }
}
