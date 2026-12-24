<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BusinessProfile extends Model
{
    use HasFactory, SoftDeletes;

    // Membership standing (Constitution 1.2, 7.4, 7.7.2, 16.2.1)
    public const STANDING_PENDING = 'pending';
    public const STANDING_GOOD = 'good_standing';
    public const STANDING_VOTING_SUSPENDED = 'voting_suspended';
    public const STANDING_SUSPENDED = 'suspended';
    public const STANDING_TERMINATED = 'terminated';
    public const STANDING_HONORARY = 'honorary';

    public const STANDINGS = [
        self::STANDING_PENDING => 'Pending first payment',
        self::STANDING_GOOD => 'Good standing',
        self::STANDING_VOTING_SUSPENDED => 'In arrears (no vote)',
        self::STANDING_SUSPENDED => 'Suspended',
        self::STANDING_TERMINATED => 'Terminated',
        self::STANDING_HONORARY => 'Honorary (life)',
    ];

    // Level 1 approval: business details & documents (Secretariat review)
    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_APPROVED = 'approved';
    public const VERIFICATION_CHANGES = 'changes_requested';
    public const VERIFICATION_RESUBMITTED = 'resubmitted';

    public const VERIFICATIONS = [
        self::VERIFICATION_PENDING => 'Under review',
        self::VERIFICATION_APPROVED => 'Details approved',
        self::VERIFICATION_CHANGES => 'Changes needed',
        self::VERIFICATION_RESUBMITTED => 'Resubmitted',
    ];

    /** Areas an admin can flag when requesting changes. */
    public const VERIFICATION_ISSUES = [
        'company_details' => 'Company details (name, sector, description)',
        'contacts' => 'Contact details (email, phone, address)',
        'registration' => 'Registration numbers (TPIN, PACRA, NAPSA, WCFCB)',
        'documents' => 'Supporting documents (missing, unclear or expired)',
        'membership' => 'Membership type or category',
        'other' => 'Other (see notes)',
    ];

    // Level 2 approval: payment
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_AWAITING = 'awaiting_verification';
    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_STATES = [
        self::PAYMENT_PAID => 'Paid in full',
        self::PAYMENT_PARTIAL => 'Partly paid',
        self::PAYMENT_AWAITING => 'Awaiting payment approval',
        self::PAYMENT_UNPAID => 'Not paid',
    ];

    protected $appends = [
        'payment_percentage',
    ];

    protected $fillable = [
        'user_id', 'company_name', 'slug', 'industry_sector', 'member_type', 'member_category', 'tpin', 'pacra_reg_no',
        'business_activities', 'short_description', 'contact_email', 'phone', 'address', 'website_url', 'social_links', 'logo_url', 'status',
        'is_active', 'membership_type', 'annual_fee', 'registration_fee', 'registration_fee_paid', 'total_paid', 'invoice_pdf_path', 'proof_of_payment_path', 'document_paths',
        'last_payment_date', 'subscription_expiry', 'membership_id',
        // Application-specific fields
        'owner_director_name', 'owner_director_phone', 'contact_person_name', 'contact_person_phone',
        'business_reg_number', 'napsa_reg_number', 'wcfcb_number', 'number_of_employees', 'annual_turnover',
        // Constitution-driven membership standing
        'membership_tier_id', 'membership_class', 'standing', 'voting_suspended_at', 'suspended_at',
        'default_notice_at', 'terminated_at', 'reinstatement_deadline', 'payment_plan_until', 'payment_plan_approved_by',
        // Two-level approval
        'verification_status', 'verification_feedback', 'verification_issues', 'verified_at', 'verified_by', 'resubmitted_at',
        // Category-based application
        'registration_category', 'registration_subtype', 'is_tourism', 'turnover_bracket', 'contact_role',
    ];

    protected function casts(): array
    {
        return [
            'business_activities' => 'array',
            'social_links' => 'array',
            'verification_issues' => 'array',
            'verified_at' => 'datetime',
            'resubmitted_at' => 'datetime',
            'is_active' => 'boolean',
            'is_tourism' => 'boolean',
            'annual_fee' => 'decimal:2',
            'registration_fee' => 'decimal:2',
            'registration_fee_paid' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'last_payment_date' => 'date',
            'subscription_expiry' => 'date',
            'voting_suspended_at' => 'datetime',
            'suspended_at' => 'datetime',
            'default_notice_at' => 'datetime',
            'terminated_at' => 'datetime',
            'reinstatement_deadline' => 'date',
            'payment_plan_until' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BusinessProfile $profile): void {
            if ($profile->membership_tier_id && (
                ($profile->exists && $profile->isDirty('membership_tier_id'))
                || blank($profile->membership_class)
                || blank($profile->member_type)
                || blank($profile->member_category)
            )) {
                $tier = $profile->relationLoaded('membershipTier') && $profile->membershipTier?->id === (int) $profile->membership_tier_id
                    ? $profile->membershipTier
                    : MembershipTier::find($profile->membership_tier_id);

                if ($tier) {
                    if ($profile->exists && $profile->isDirty('membership_tier_id') && ! $profile->isDirty('membership_class') || blank($profile->membership_class)) {
                        $profile->membership_class = $tier->class;
                    }
                    if ($profile->exists && $profile->isDirty('membership_tier_id') && ! $profile->isDirty('member_type') || blank($profile->member_type)) {
                        $profile->member_type = $tier->class_label;
                    }
                    if ($profile->exists && $profile->isDirty('membership_tier_id') && ! $profile->isDirty('member_category') || blank($profile->member_category)) {
                        $profile->member_category = $tier->option_label;
                    }
                }
            }

            if (!$profile->isDirty('company_name') && !blank($profile->slug)) {
                return;
            }

            $base = Str::slug((string) $profile->company_name);
            $base = $base !== '' ? $base : 'business-profile';
            $slug = $base;
            $counter = 1;

            while (static::query()
                ->where('slug', $slug)
                ->when($profile->exists, fn ($query) => $query->where('id', '!=', $profile->id))
                ->exists()) {
                $slug = $base . '-' . $counter;
                $counter++;
            }

            $profile->slug = $slug;
        });
    }

    public function getLogoUrlAttribute($value): ?string
    {
        if (!$value) {
            return null;
        }

        $value = (string) $value;

        if (str_starts_with($value, 'data:')) {
            return $value;
        }

        // For full URLs, convert same-origin /storage paths to relative paths so they remain valid
        // even if APP_URL/port differs between environments.
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            $path = parse_url($value, PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/storage/')) {
                $relativePath = ltrim(str_replace('/storage/', '', $path), '/');
                return Storage::disk('public')->exists($relativePath) ? $path : null;
            }

            return $value;
        }

        $normalized = $value;
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = '/' . $normalized;
        } elseif (!str_starts_with($normalized, '/storage/')) {
            $normalized = '/storage/' . ltrim($normalized, '/');
        }

        $relativePath = ltrim(str_replace('/storage/', '', $normalized), '/');

        return Storage::disk('public')->exists($relativePath) ? $normalized : null;
    }

    public function getPaymentPercentageAttribute(): float
    {
        $annualFee = (float) ($this->annual_fee ?? 0);
        $totalPaid = (float) ($this->total_paid ?? 0);

        if ($annualFee <= 0) {
            return 0;
        }

        return round(($totalPaid / $annualFee) * 100, 2);
    }

    /** @deprecated Use syncListing(); kept for existing callers. */
    public function reevaluateFinancialHealth(): void
    {
        $this->syncListing();
    }

    // ── Two-level approval ────────────────────────────────────────────

    public function isEntityApproved(): bool
    {
        return $this->verification_status === self::VERIFICATION_APPROVED;
    }

    /**
     * Level 2: the one-time registration fee paid in full, plus at least the activation threshold (50%)
     * of this year's subscription verified (or nothing to pay).
     */
    public function isPaymentApproved(): bool
    {
        if ($this->isHonorary()) {
            return true;
        }

        if ($this->registration_outstanding > 0) {
            return false;
        }

        $annualFee = (float) ($this->annual_fee ?? 0);
        if ($annualFee <= 0) {
            return true;
        }

        $threshold = (float) Setting::get('membership.activation_threshold', 0.5);
        if (((float) ($this->total_paid ?? 0)) / $annualFee >= $threshold - 0.00001) {
            return true;
        }

        return $this->isInRenewalGrace();
    }

    /**
     * A renewing member who paid last year in full stays listed while the new year is unpaid;
     * the standing rules suspend (and unlist) them after 31 March (Constitution 7.7.2).
     */
    public function isInRenewalGrace(): bool
    {
        if (in_array($this->standing, [self::STANDING_SUSPENDED, self::STANDING_TERMINATED, self::STANDING_PENDING], true)) {
            return false;
        }

        $subscriptions = $this->relationLoaded('subscriptions') ? $this->subscriptions : $this->subscriptions()->get();
        $currentYear = (int) $subscriptions->max('year');

        return $subscriptions->contains(fn (MembershipSubscription $s) => (int) $s->year < $currentYear && $s->isPaidInFull());
    }

    public function hasPaymentAwaitingApproval(): bool
    {
        if (array_key_exists('has_pending_payment', $this->attributes)) {
            return (bool) $this->attributes['has_pending_payment'];
        }

        return $this->payments()->where('status', 'pending_verification')->exists();
    }

    public function paymentApprovalState(): string
    {
        $annualFee = (float) ($this->annual_fee ?? 0);
        $paid = (float) ($this->total_paid ?? 0);

        return match (true) {
            $this->isHonorary() => self::PAYMENT_PAID,
            $this->registration_outstanding <= 0 && (($annualFee > 0 && $paid >= $annualFee) || ($annualFee <= 0 && ($paid > 0 || (float) $this->registration_fee > 0))) => self::PAYMENT_PAID,
            $this->hasPaymentAwaitingApproval() => self::PAYMENT_AWAITING,
            $paid > 0 || (float) $this->registration_fee_paid > 0 => self::PAYMENT_PARTIAL,
            default => self::PAYMENT_UNPAID,
        };
    }

    public function getVerificationLabelAttribute(): string
    {
        return self::VERIFICATIONS[$this->verification_status] ?? 'Under review';
    }

    public function getPaymentStateLabelAttribute(): string
    {
        return self::PAYMENT_STATES[$this->paymentApprovalState()];
    }

    public function hasAllRequiredDocuments(): bool
    {
        return $this->missingDocuments() === [];
    }

    public function hasVerifiedOwnerEmail(): bool
    {
        if (! $this->user_id) {
            return true;
        }

        $owner = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        return ! $owner || $owner->hasVerifiedEmail();
    }

    public function isListed(): bool
    {
        return $this->isEntityApproved()
            && $this->hasAllRequiredDocuments()
            && $this->hasVerifiedOwnerEmail()
            && $this->isPaymentApproved()
            && ! in_array($this->standing, [self::STANDING_SUSPENDED, self::STANDING_TERMINATED], true)
            && ! in_array($this->status, ['suspended', 'deactivated'], true) // set by an admin or the standing rules
            && ! $this->trashed();
    }

    /** What still stands between this business and the directory (for members and admins). */
    public function listingBlockers(): array
    {
        $blockers = [];
        if (! $this->hasVerifiedOwnerEmail()) {
            $ownerEmail = $this->user?->email;
            $blockers[] = $ownerEmail
                ? "Verify your account email address ({$ownerEmail})"
                : 'Verify your account email address';
        }
        $missing = $this->missingDocuments();
        if ($missing !== []) {
            $blockers[] = 'Upload all required documents (' . count($missing) . ' missing: ' . implode(', ', $missing) . ')';
        }
        if (! $this->isEntityApproved()) {
            $blockers[] = match ($this->verification_status) {
                self::VERIFICATION_CHANGES => 'Update your details as requested and resubmit',
                self::VERIFICATION_RESUBMITTED => 'Resubmitted details are being reviewed',
                default => 'Business details are being reviewed',
            };
        }
        if (! $this->isPaymentApproved()) {
            $threshold = (int) round((float) Setting::get('membership.activation_threshold', 0.5) * 100);
            $blockers[] = match (true) {
                $this->hasPaymentAwaitingApproval() => 'Your proof of payment is awaiting approval',
                $this->registration_outstanding > 0 => 'Pay the ZMW ' . number_format((float) $this->registration_fee) . " registration fee and at least {$threshold}% of the annual fee",
                default => "Pay at least {$threshold}% of the annual fee",
            };
        }
        if (in_array($this->standing, [self::STANDING_SUSPENDED, self::STANDING_TERMINATED], true)) {
            $blockers[] = 'Membership is ' . strtolower($this->standing_label) . ' for unpaid subscriptions';
        } elseif (in_array($this->status, ['suspended', 'deactivated'], true)) {
            $blockers[] = 'Membership has been ' . $this->status . ' by the Secretariat';
        }

        return $blockers;
    }

    /**
     * The single listing rule: listed only when details AND payment are approved and the member is not
     * suspended/terminated. "status = approved" means listed (all directory queries rely on it).
     */
    public function syncListing(): void
    {
        $wasListed = $this->getOriginal('status') === 'approved' && (bool) $this->getOriginal('is_active');
        $listed = $this->isListed();

        $status = $listed
            ? 'approved'
            : (in_array($this->status, ['suspended', 'deactivated'], true) ? $this->status : 'pending');

        $this->forceFill(['is_active' => $listed, 'status' => $status]);
        if ($this->isDirty()) {
            $this->saveQuietly();
        }

        if ($listed && ! $wasListed && filled($this->contact_email)) {
            try {
                \Illuminate\Support\Facades\Mail::to($this->contact_email)->send(new \App\Mail\WelcomeApprovedMember($this->fresh()));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send listing welcome email', ['profile_id' => $this->id, 'error' => $e->getMessage()]);
            }
        }
    }

    // ── Figures shown on both ends ────────────────────────────────────

    /** Subscription still owed plus any unpaid registration fee. */
    public function getBalanceAttribute(): float
    {
        return round(max(0, (float) ($this->annual_fee ?? 0) - (float) ($this->total_paid ?? 0)) + $this->registration_outstanding, 2);
    }

    /** Unpaid part of the one-time registration fee (0 for members who joined before it was charged). */
    public function getRegistrationOutstandingAttribute(): float
    {
        return max(0, round((float) ($this->registration_fee ?? 0) - (float) ($this->registration_fee_paid ?? 0), 2));
    }

    /** Least a member must still pay to be listed: the rest of the registration fee plus the subscription threshold. */
    public function getAmountToListAttribute(): float
    {
        $threshold = (float) Setting::get('membership.activation_threshold', 0.5);
        $subscriptionShort = max(0, (float) ($this->annual_fee ?? 0) * $threshold - (float) ($this->total_paid ?? 0));

        return round($this->registration_outstanding + $subscriptionShort, 2);
    }

    /** Due date of the oldest open invoice. */
    public function getBalanceDueDateAttribute(): ?\Carbon\CarbonInterface
    {
        if ($this->balance <= 0) {
            return null;
        }

        $due = $this->invoices()
            ->whereIn('status', ['Unpaid', 'Partially Paid', 'Pending Verification'])
            ->orderBy('due_date')
            ->value('due_date');

        return $due ? \Illuminate\Support\Carbon::parse($due) : null;
    }

    /** Next renewal: 1 January after the current subscription year (Constitution 16.2.2). */
    public function getRenewalDateAttribute(): ?\Carbon\CarbonInterface
    {
        if ($this->isHonorary()) {
            return null;
        }

        $year = $this->relationLoaded('subscriptions')
            ? $this->subscriptions->max('year')
            : $this->subscriptions()->max('year');

        return \Illuminate\Support\Carbon::create(((int) ($year ?: now()->year)) + 1, 1, 1);
    }

    public function documents()
    {
        return $this->hasMany(BusinessDocument::class)->orderBy('id');
    }

    /** Documents required before registration categories existed (businesses with no category). */
    public const REQUIRED_DOCUMENTS = [
        'certificate_of_incorporation' => 'Certificate of Incorporation',
        'tpin_certificate' => 'TPIN Certificate',
        'zra_tax_clearance' => 'ZRA Tax Clearance',
        'company_profile' => 'Company Profile',
    ];

    /**
     * What this business must upload, based on its registration category.
     *
     * @return array{required: list<string>, optional: list<string>, one_of: list<string>}
     */
    public function documentRequirements(): array
    {
        if (blank($this->registration_category)) {
            return ['required' => array_keys(self::REQUIRED_DOCUMENTS), 'optional' => [], 'one_of' => []];
        }

        return \App\Support\ApplicationRequirements::for($this->registration_category, $this->registration_subtype, (bool) $this->is_tourism);
    }

    public function getRegistrationCategoryLabelAttribute(): ?string
    {
        $label = \App\Support\ApplicationRequirements::categoryLabel($this->registration_category);
        $subtype = \App\Support\ApplicationRequirements::CATEGORIES[$this->registration_category]['subtypes'][$this->registration_subtype] ?? null;

        return $label && $subtype ? "{$label} ({$subtype})" : $label;
    }

    /**
     * Uploaded registration documents as [label => public URL].
     */
    public function documentLinks(): array
    {
        $links = [];
        $counts = [];
        foreach ($this->documentFiles() as $doc) {
            $counts[$doc->document_type] = ($counts[$doc->document_type] ?? 0) + 1;
            $label = $doc->label . ($counts[$doc->document_type] > 1 ? " ({$counts[$doc->document_type]})" : '');
            $links[$label] = $doc->url;
        }

        return $links;
    }

    /** @return array<string, list<string>> document type => stored paths */
    public function documentPathsByType(): array
    {
        return $this->documentFiles()->groupBy('document_type')
            ->map(fn ($docs) => $docs->pluck('path')->values()->all())
            ->all();
    }

    /** @return \Illuminate\Support\Collection<int, BusinessDocument> */
    private function documentFiles(): \Illuminate\Support\Collection
    {
        $docs = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();
        $raw = $this->document_paths;
        $legacy = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        if ($docs->isNotEmpty() || $legacy === []) {
            return $docs;
        }

        // Legacy profiles that only have the old document_paths JSON.
        return collect($legacy)
            ->filter(fn ($path) => filled($path) && is_string($path))
            ->map(fn (string $path, string $type) => new BusinessDocument(['document_type' => $type, 'path' => $path]))
            ->values();
    }

    /**
     * Required documents (uploaded or missing), the "at least one of" group, then any other
     * uploaded files. A type with several files gives one tile per file.
     *
     * @return list<array{key: string, label: string, url: ?string, ext: ?string, required: bool}>
     */
    public function documentItems(): array
    {
        $req = $this->documentRequirements();
        $byType = $this->documentFiles()->groupBy('document_type');
        $label = fn (string $type): string => \App\Support\ApplicationRequirements::label($type);

        $tiles = function (string $type, bool $required) use ($byType, $label): array {
            $files = $byType->get($type, collect())->values();

            return $files->map(fn (BusinessDocument $doc, int $i) => [
                'key' => $type,
                'label' => $label($type) . ($files->count() > 1 ? ' (' . ($i + 1) . ')' : ''),
                'url' => $doc->url,
                'ext' => $doc->extension,
                'required' => $required,
                'check_status' => $doc->check_status ?: BusinessDocument::CHECK_PENDING,
                'check_label' => $doc->check_label,
                'check_notes' => $doc->check_notes ?? [],
                'extracted_data' => $doc->extracted_data ?? [],
                'expires_at' => $doc->expires_at?->format('d M Y'),
                'verify_url' => $type === 'napsa_certificate' ? \App\Services\DocumentVerification\DocumentVerifier::NAPSA_VERIFY_URL : null,
            ])->all();
        };

        $items = [];
        $shown = [];
        foreach ($req['required'] as $type) {
            $shown[] = $type;
            $files = $tiles($type, true);
            $items = [...$items, ...($files ?: [[
                'key' => $type, 'label' => $label($type), 'url' => null, 'ext' => null, 'required' => true,
            ]])];
        }

        if ($req['one_of']) {
            $shown = [...$shown, ...$req['one_of']];
            $uploaded = [];
            foreach ($req['one_of'] as $type) {
                $uploaded = [...$uploaded, ...$tiles($type, true)];
            }
            $items = [...$items, ...($uploaded ?: [[
                'key' => 'one_of',
                'label' => 'One of: ' . collect($req['one_of'])->map($label)->implode(', '),
                'options' => collect($req['one_of'])->map($label)->values()->all(),
                'options_map' => collect($req['one_of'])->mapWithKeys(fn (string $t) => [$t => $label($t)])->all(),
                'url' => null, 'ext' => null, 'required' => true,
            ]])];
        }

        foreach ($byType->keys()->diff($shown) as $type) {
            $items = [...$items, ...$tiles((string) $type, false)];
        }

        return $items;
    }

    /** Required documents still missing (labels). */
    public function missingDocuments(): array
    {
        return collect($this->documentItems())->whereNull('url')->pluck('label')->values()->all();
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Establish the relationship back to the user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'profile_id');
    }

    public function payments()
    {
        return $this->hasMany(BusinessPayment::class, 'profile_id');
    }

    public function membershipTier()
    {
        return $this->belongsTo(MembershipTier::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(MembershipSubscription::class)->orderBy('year');
    }

    public function paymentPlanApprover()
    {
        return $this->belongsTo(User::class, 'payment_plan_approved_by');
    }

    public function getStandingLabelAttribute(): string
    {
        return self::STANDINGS[$this->standing] ?? ucfirst(str_replace('_', ' ', (string) $this->standing));
    }

    public function isHonorary(): bool
    {
        return $this->membership_class === MembershipTier::CLASS_HONORARY
            || $this->standing === self::STANDING_HONORARY;
    }

    public function hasActivePaymentPlan(?\Carbon\CarbonInterface $on = null): bool
    {
        $on ??= now();

        return $this->payment_plan_until !== null && $this->payment_plan_until->endOfDay()->gte($on);
    }

    /**
     * Member in Good Standing (Constitution 1.2 / 7.4): current year fully paid and no suspension.
     */
    public function isInGoodStanding(): bool
    {
        return in_array($this->standing, [self::STANDING_GOOD, self::STANDING_HONORARY], true);
    }

    /**
     * Number of consecutive fully-paid calendar years ending with the current (or previous) year.
     */
    public function consecutivePaidYears(?int $upToYear = null): int
    {
        $upToYear ??= (int) now()->year;
        $paidYears = $this->subscriptions
            ->filter(fn (MembershipSubscription $s) => $s->isPaidInFull())
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        // Allow the streak to end last year if this year's subscription isn't paid yet.
        $year = in_array($upToYear, $paidYears, true) ? $upToYear : $upToYear - 1;
        $count = 0;
        while (in_array($year, $paidYears, true)) {
            $count++;
            $year--;
        }

        return $count;
    }

    /**
     * Constitution 9.1 / 9.1.2: voters must be in good standing and fully paid up for at least two years.
     */
    public function canVote(): bool
    {
        if ($this->isHonorary() || $this->membership_class === MembershipTier::CLASS_ASSOCIATE) {
            return false; // 9.1.2 and 10.1.4(d)
        }

        return $this->standing === self::STANDING_GOOD && $this->consecutivePaidYears() >= 2;
    }

    /**
     * Constitution 10.1.4: candidates must be fully paid up for the past three years and in good standing.
     */
    public function canContestBoard(): bool
    {
        if ($this->isHonorary() || $this->membership_class === MembershipTier::CLASS_ASSOCIATE) {
            return false;
        }

        return $this->standing === self::STANDING_GOOD && $this->consecutivePaidYears() >= 3;
    }

    // ── Tier entitlements ─────────────────────────────────────────────

    public function hasTierFeature(string $feature): bool
    {
        return (bool) $this->membershipTier?->hasFeature($feature);
    }

    /**
     * Effective event delegate seat cap for this business.
     * An explicit per-event override takes precedence over the tier's default delegation capacity.
     */
    public function eventDelegateLimit(?ChamberEvent $event = null): ?int
    {
        if ($event !== null && $event->per_business_limit !== null) {
            return (int) $event->per_business_limit;
        }

        $tierLimit = $this->membershipTier?->max_event_delegates;

        return $tierLimit !== null ? (int) $tierLimit : null;
    }

    /**
     * How many business profiles a member account may list: the highest allowance among the tiers
     * of the businesses it already has (Tier 0: 1, Tier 1: 2, Tier 2: 3, Tier 3: 4, Tier 4: 1).
     * An account with no business yet may always register its first one.
     */
    public static function profileLimitFor(?int $userId): int
    {
        $limit = MembershipTier::query()
            ->whereIn('id', static::where('user_id', $userId)->whereNotNull('membership_tier_id')->select('membership_tier_id'))
            ->max('max_business_profiles');

        return max(1, (int) $limit);
    }

    /** Whether the member account may register another business profile. */
    public static function canAddProfile(?int $userId): bool
    {
        return static::where('user_id', $userId)->count() < static::profileLimitFor($userId);
    }

    /** Maximum active job/opportunity listings allowed by this business's tier (null = unlimited). */
    public function maxActiveOpportunities(): ?int
    {
        $limit = $this->membershipTier?->max_active_opportunities;

        return $limit !== null ? (int) $limit : null;
    }

    public function directoryPlacement(): string
    {
        return $this->membershipTier?->directory_placement ?? MembershipTier::PLACEMENT_STANDARD;
    }
}
