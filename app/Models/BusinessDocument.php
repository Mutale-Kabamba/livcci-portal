<?php

namespace App\Models;

use App\Support\ApplicationRequirements;
use App\Support\PublicFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One uploaded registration document (a business can have several files per type). */
class BusinessDocument extends Model
{
    protected $fillable = ['business_profile_id', 'document_type', 'path', 'original_name', 'mime_type', 'size'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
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
}
