<x-filament-widgets::widget>
    @php
        $businesses = $this->getBusinesses();
        $unpaidInvoices = $this->getUnpaidInvoices();
        $unpaidProfileIds = $this->getUnpaidProfileIds();
        $totalDues = $this->getTotalOutstandingDues();
        $firstUnpaid = $this->getFirstUnpaidInvoice();
        $userName = auth()->user()?->name ?? 'Member';
    @endphp

    <!-- Modern Welcome Banner -->
    <div class="liv-hero-banner">
        <div>
            <p style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                LiVCCI Member Workspace
            </p>
            <h2 style="margin-top: 0.2rem; font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em;">
                Welcome back, {{ $userName }}
            </h2>
            <p style="margin-top: 0.25rem; font-size: 0.85rem; opacity: 0.9;">
                Manage your registered businesses, download invoices &amp; certificates, and connect with the Chamber.
            </p>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.6rem;">
            @if ($totalDues > 0 && $firstUnpaid)
                <button
                    type="button"
                    data-profile-id="{{ $firstUnpaid->profile_id }}"
                    data-invoice-id="{{ $firstUnpaid->id }}"
                    data-amount="{{ (float) $firstUnpaid->amount }}"
                    data-business-name="{{ e($firstUnpaid->businessProfile?->company_name ?? 'Membership Dues') }}"
                    data-invoice-number="{{ e($firstUnpaid->invoice_number ?? '') }}"
                    onclick="window.openMakePaymentFromEl(this)"
                    style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.55rem 1rem; border-radius: 0.65rem; border: 0; background: #f4b223; color: #1d2a68; font-size: 0.84rem; font-weight: 800; cursor: pointer;"
                >
                    <span>💳</span>
                    <span>Make Payment (ZMW {{ number_format($totalDues, 2) }})</span>
                </button>
            @endif

            @if ($businesses->count() < 4)
                {{ $this->addBusinessAction }}
            @endif
        </div>
    </div>

    <!-- My Business Profiles (Reference-style Member Cards) -->
    <x-filament::section>
        <x-slot name="heading">
            My Business Profiles
        </x-slot>

        <x-slot name="description">
            Your Chamber-registered member cards, contact details, subscription status, and instant document downloads.
        </x-slot>

        @if ($businesses->isEmpty())
            <div style="padding: 2.5rem 1rem; text-align: center;">
                <p style="font-size: 0.95rem; font-weight: 700;">No business profiles registered yet</p>
                <p style="margin-top: 0.35rem; font-size: 0.82rem; color: #64748b;">
                    Register your first business to unlock your digital invoice, directory listing, and membership certificate.
                </p>
                <div style="margin-top: 1.1rem;">
                    {{ $this->addBusinessAction }}
                </div>
            </div>
        @else
            <div class="liv-grid-2">
                @foreach ($businesses as $profile)
                    @php
                        $score = $this->getCompletionScore($profile);
                        $activities = $this->getActivities($profile);
                        $hasUnpaid = in_array($profile->id, $unpaidProfileIds);
                        $annualFee = (float) ($profile->annual_fee ?? 0);
                        $totalPaid = (float) ($profile->total_paid ?? 0);
                        $balance = max(0, $annualFee - $totalPaid);
                        $status = strtolower((string) ($profile->status ?? 'pending'));
                        $dotColor = match ($status) {
                            'approved' => '#22c55e',
                            'pending' => '#f59e0b',
                            'suspended', 'deactivated' => '#ef4444',
                            default => '#3b82f6',
                        };
                        $pillClass = match ($status) {
                            'approved' => 'liv-pill-approved',
                            'pending' => 'liv-pill-pending',
                            'suspended', 'deactivated' => 'liv-pill-danger',
                            default => 'liv-pill-pending',
                        };
                        $barColor = $score >= 80 ? '#10b981' : ($score >= 60 ? '#2563eb' : '#f59e0b');
                        $initials = collect(explode(' ', trim((string) $profile->company_name)))
                            ->filter()
                            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                            ->take(2)
                            ->implode('') ?: 'LV';
                    @endphp

                    <div class="liv-member-card">
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <!-- Top Identity Row: Avatar + Status Dot + Name + Status Pill -->
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div class="liv-member-avatar-wrap">
                                    @if ($profile->logo_url)
                                        <img src="{{ $profile->logo_url }}" alt="{{ $profile->company_name }}" class="liv-member-avatar" style="background: #fff;" />
                                    @else
                                        <div class="liv-member-avatar">{{ $initials }}</div>
                                    @endif
                                    <span class="liv-status-dot" style="background: {{ $dotColor }};" title="{{ ucfirst($status) }}"></span>
                                </div>

                                <div style="min-width: 0; flex: 1;">
                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                        <h3 style="font-size: 1.05rem; font-weight: 800; letter-spacing: -0.01em; line-height: 1.25;">
                                            {{ $profile->company_name }}
                                        </h3>
                                        <span class="liv-pill-status {{ $pillClass }}">
                                            {{ ucfirst($status) }}
                                        </span>
                                    </div>
                                    <p style="margin-top: 0.2rem; font-size: 0.8rem; font-weight: 600; color: #64748b;">
                                        {{ $profile->industry_sector ?: 'General Business' }}
                                    </p>
                                    <p style="margin-top: 0.1rem; font-size: 0.74rem; color: #94a3b8;">
                                        {{ $profile->member_type ?: 'Member' }}
                                        @if ($profile->created_at)
                                            · Joined {{ $profile->created_at->format('M Y') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <!-- Inline 3-Column Metrics Row -->
                            <div class="liv-inline-stats">
                                <div>
                                    <div class="liv-inline-stat-label">Annual Fee</div>
                                    <div class="liv-inline-stat-val">ZMW {{ number_format($annualFee, 0) }}</div>
                                </div>
                                <div>
                                    <div class="liv-inline-stat-label">Total Paid</div>
                                    <div class="liv-inline-stat-val" style="color: #16a34a;">ZMW {{ number_format($totalPaid, 0) }}</div>
                                </div>
                                <div>
                                    <div class="liv-inline-stat-label">Balance</div>
                                    <div class="liv-inline-stat-val" style="color: {{ $balance > 0 ? '#d97706' : '#16a34a' }};">
                                        ZMW {{ number_format($balance, 0) }}
                                    </div>
                                </div>
                            </div>

                            <!-- About Snippet -->
                            <div>
                                <p style="font-size: 0.74rem; font-weight: 700; color: #64748b; margin-bottom: 0.25rem;">About</p>
                                <p style="font-size: 0.82rem; color: #64748b; line-height: 1.55;">
                                    {{ \Illuminate\Support\Str::limit($profile->short_description ?: 'No description provided.', 150) }}
                                </p>
                            </div>

                            <!-- Icon-led Contact & Metadata Rows -->
                            <div class="liv-meta-list">
                                @if ($profile->contact_email)
                                    <div class="liv-meta-row">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                        <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $profile->contact_email }}</span>
                                    </div>
                                @endif
                                @if ($profile->phone)
                                    <div class="liv-meta-row">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" /></svg>
                                        <span>{{ $profile->phone }}</span>
                                    </div>
                                @endif
                                @if ($profile->address)
                                    <div class="liv-meta-row">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
                                        <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $profile->address }}</span>
                                    </div>
                                @endif
                                @if ($profile->tpin)
                                    <div class="liv-meta-row">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" /></svg>
                                        <span>TPIN: {{ $profile->tpin }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Soft Pastel Activity Pills -->
                            @if (count($activities) > 0)
                                <div>
                                    <p style="font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 0.4rem;">Activities</p>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                        @foreach (array_slice($activities, 0, 4) as $act)
                                            <span class="liv-skill-pill">{{ $act }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Profile Completion Meter -->
                            <div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.72rem; margin-bottom: 0.3rem;">
                                    <span style="font-weight: 600; color: #64748b;">Profile Completion</span>
                                    <span style="font-weight: 700;">{{ $score }}%</span>
                                </div>
                                <div class="liv-progress-track">
                                    <div class="liv-progress-fill" style="width: {{ $score }}%; background: {{ $barColor }};"></div>
                                </div>
                            </div>

                            @if ($hasUnpaid)
                                <div class="liv-alert-warning">
                                    <span>⚠</span>
                                    <span>Annual dues unpaid — download your invoice below.</span>
                                </div>
                            @endif
                        </div>

                        <!-- Bottom Action Buttons (Primary Gradient + Secondary Soft Pills) -->
                        <div class="liv-btn-row">
                            @php
                                $profileUnpaid = $unpaidInvoices->firstWhere('profile_id', $profile->id);
                            @endphp

                            @if ($profileUnpaid)
                                <button
                                    type="button"
                                    data-profile-id="{{ $profile->id }}"
                                    data-invoice-id="{{ $profileUnpaid->id }}"
                                    data-amount="{{ (float) $profileUnpaid->amount }}"
                                    data-business-name="{{ e($profile->company_name) }}"
                                    data-invoice-number="{{ e($profileUnpaid->invoice_number ?? '') }}"
                                    onclick="window.openMakePaymentFromEl(this)"
                                    class="liv-btn-primary"
                                    style="border: 0; cursor: pointer;"
                                >
                                    Make Payment
                                </button>
                            @endif

                            <a
                                href="{{ route('profile.business.invoice.download', $profile) }}"
                                target="_blank"
                                class="{{ $profileUnpaid ? 'liv-btn-secondary' : 'liv-btn-primary' }}"
                            >
                                Invoice PDF
                            </a>

                            <a
                                href="{{ \App\Filament\Member\Resources\MyBusinessResource::getUrl('edit', ['record' => $profile]) }}"
                                class="liv-btn-secondary"
                            >
                                Edit Profile
                            </a>

                            @if ($status === 'approved')
                                <a
                                    href="{{ route('profile.business.certificate.download', $profile) }}"
                                    target="_blank"
                                    class="liv-btn-secondary"
                                    style="color: #15803d; border-color: rgba(34, 197, 94, 0.35);"
                                >
                                    Certificate
                                </a>
                            @else
                                <a
                                    href="{{ \App\Filament\Member\Resources\MyBusinessResource::getUrl('view', ['record' => $profile]) }}"
                                    class="liv-btn-secondary"
                                >
                                    View Details
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
