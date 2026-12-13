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
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'is_public' => 'boolean',
            'show_on_website' => 'boolean',
        ];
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
