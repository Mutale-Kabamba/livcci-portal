<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Anyone the Chamber invoices for non-membership income. Members link to their business profile. */
class Customer extends Model
{
    protected $fillable = ['name', 'business_profile_id', 'contact_person', 'email', 'phone', 'tpin', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** The customer record for a member business, created from its profile when first needed. */
    public static function forProfile(BusinessProfile $profile): self
    {
        return static::firstOrCreate(['business_profile_id' => $profile->id], [
            'name' => $profile->company_name,
            'email' => $profile->contact_email,
            'tpin' => $profile->tpin ?? null,
            'is_active' => true,
        ]);
    }

    public function isMemberInGoodStanding(): bool
    {
        return $this->businessProfile?->standing === BusinessProfile::STANDING_GOOD;
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function balance(): float
    {
        return round((float) $this->invoices()->whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])
            ->selectRaw('COALESCE(SUM(total - amount_paid), 0) as due')->value('due'), 2);
    }
}
