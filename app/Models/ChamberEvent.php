<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ChamberEvent extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'type',
        'event_date',
        'event_end_date',
        'description',
        'image_url',
        'external_link',
    ];

    protected $casts = [
        'event_date' => 'date',
        'event_end_date' => 'date',
    ];

    protected static function booted(): void
    {
        // The address is set once from the title and kept, so shared links keep working.
        static::saving(function (ChamberEvent $event): void {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug((string) $event->title, $event->id);
            }
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($title, 80, '')) ?: 'news';
        $slug = $base;
        $n = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }
}
