<?php

namespace App\Models;

use App\Support\ApplicationRequirements;
use App\Support\PublicFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One uploaded registration document (a business can have several files per type). */
class BusinessDocument extends Model
{
    public const CHECK_PENDING = 'pending';
    public const CHECK_PASSED = 'passed';
    public const CHECK_WARNING = 'warning';
    public const CHECK_FAILED = 'failed';
    public const CHECK_MANUAL = 'manual_review';

    public const CHECK_LABELS = [
        self::CHECK_PENDING => 'Not checked',
        self::CHECK_PASSED => 'Verified',
        self::CHECK_WARNING => 'Needs attention',
        self::CHECK_FAILED => 'Issue found',
        self::CHECK_MANUAL => 'Manual review',
    ];

    protected $fillable = [
        'business_profile_id',
        'document_type',
        'path',
        'original_name',
        'mime_type',
        'size',
        'check_status',
        'extracted_data',
        'check_notes',
        'expires_at',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'extracted_data' => 'array',
            'check_notes' => 'array',
            'expires_at' => 'date',
            'checked_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function getLabelAttribute(): string
    {
        return ApplicationRequirements::label($this->document_type);
    }

    public function getUrlAttribute(): string
    {
        return PublicFile::url($this->path);
    }

    public function getExtensionAttribute(): ?string
    {
        $ext = pathinfo($this->original_name ?: $this->path, PATHINFO_EXTENSION);

        return $ext !== '' ? strtoupper($ext) : null;
    }

    public function getCheckLabelAttribute(): string
    {
        return self::CHECK_LABELS[$this->check_status] ?? 'Not checked';
    }
}
