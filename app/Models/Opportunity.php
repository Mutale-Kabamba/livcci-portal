<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Jobs, internships, scholarships and similar posts. Members submit them from the portal;
 * an admin approves them before they appear on the public /opportunities page.
 */
class Opportunity extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending review',
        self::STATUS_APPROVED => 'Live',
        self::STATUS_REJECTED => 'Not approved',
    ];

    public const TYPES = [
        'job' => 'Job',
        'internship' => 'Internship',
        'scholarship' => 'Scholarship',
        'training' => 'Training',
        'tender' => 'Tender',
        'other' => 'Other',
    ];

    protected $fillable = [
        'slug', 'title', 'type', 'business_profile_id', 'organisation', 'location', 'description',
        'deadline', 'apply_url', 'apply_email', 'image_path', 'status', 'rejection_reason',
        'submitted_by', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Opportunity $opportunity) {
            if (blank($opportunity->slug)) {
                $opportunity->slug = Str::slug(Str::limit($opportunity->title, 60, '')) . '-' . Str::lower(Str::random(5));
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Approved and still open (no deadline, or deadline today or later). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where(fn (Builder $q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today()));
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getIsClosingSoonAttribute(): bool
    {
        return $this->deadline !== null && $this->deadline->isBetween(today(), today()->addDays(7));
    }

    public function getApplyHrefAttribute(): ?string
    {
        if (filled($this->apply_url)) {
            return $this->apply_url;
        }

        return filled($this->apply_email) ? 'mailto:' . $this->apply_email : null;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && ($this->deadline === null || $this->deadline->gte(today()));
    }
}
