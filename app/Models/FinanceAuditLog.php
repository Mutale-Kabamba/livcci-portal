<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use RuntimeException;

/** Append-only record of finance actions: who did what, when. */
class FinanceAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'summary', 'details'];

    protected $casts = ['details' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new RuntimeException('Audit log entries cannot be changed.'));
        static::deleting(fn () => throw new RuntimeException('Audit log entries cannot be deleted.'));
    }

    public static function record(string $action, string $summary, ?Model $subject = null, array $details = []): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'summary' => $summary,
            'details' => $details ?: null,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
