<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalDocument extends Model
{
    public const MEMBER_CATEGORIES = [
        'Invoice' => 'Invoice',
        'Receipt' => 'Receipt',
        'Quotation' => 'Quotation',
        'Company Document' => 'Company Document',
    ];

    public const CHAMBER_CATEGORIES = [
        'Minutes' => 'Minutes',
        'Form' => 'Form',
        'Policy' => 'Policy',
        'Other Document' => 'Other Document',
    ];

    protected $fillable = [
        'title',
        'scope',
        'category',
        'business_profile_id',
        'uploaded_by',
        'file_path',
        'description',
        'document_date',
        'is_public',
        'show_on_website',
        'eligible_tier_ids',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'is_public' => 'boolean',
            'show_on_website' => 'boolean',
            'eligible_tier_ids' => 'array',
        ];
    }

    /**
     * Whether a member holding any of the given tier IDs can download this document.
     * Documents with no eligible_tier_ids set are open to all members.
     *
     * @param  array<int>  $tierIds
     */
    public function isAccessibleByTierIds(array $tierIds): bool
    {
        $required = array_values(array_filter(array_map('intval', (array) $this->eligible_tier_ids)));
        if ($required === []) {
            return true;
        }

        return count(array_intersect($required, array_map('intval', $tierIds))) > 0;
    }

    /** @return list<string> */
    public function requiredTierNames(): array
    {
        $required = array_values(array_filter(array_map('intval', (array) $this->eligible_tier_ids)));
        if ($required === []) {
            return [];
        }

        return MembershipTier::whereIn('id', $required)
            ->orderBy('sort')
            ->pluck('name')
            ->all();
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
