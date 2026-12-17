<x-filament-widgets::widget>
    @php
        $businesses = $this->getBusinesses();
        $openInvoices = $this->getOpenInvoices();
        $totalDues = $this->getTotalOutstandingDues();
        $firstOwing = $this->getFirstOwing();
        $userName = auth()->user()?->name ?? 'Member';
    @endphp

    <div class="liv-hero-banner">
        <div>
            <p style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                LiVCCI Member Workspace
            </p>
            <h2 style="margin-top: 0.2rem; font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em;">
                Welcome back, {{ $userName }}
            </h2>
            <p style="margin-top: 0.25rem; font-size: 0.85rem; opacity: 0.9;">
                Manage your businesses, payments, invoices and certificates.
            </p>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.6rem;">
            @if ($totalDues > 0 && $firstOwing)
                <button
                    type="button"
                    data-profile-id="{{ $firstOwing->id }}"
                    data-invoice-id="{{ $openInvoices->get($firstOwing->id)?->id }}"
                    data-amount="{{ $firstOwing->balance }}"
                    data-business-name="{{ e($firstOwing->company_name) }}"
                    data-invoice-number="{{ e($openInvoices->get($firstOwing->id)?->invoice_number ?? '') }}"
                    onclick="window.openMakePaymentFromEl(this)"
                    class="liv-hero-pay"
                >
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2 5a2 2 0 012-2h12a2 2 0 012 2v1H2V5z"/><path fill-rule="evenodd" d="M2 8h16v7a2 2 0 01-2 2H4a2 2 0 01-2-2V8zm3 4a1 1 0 011-1h2a1 1 0 110 2H6a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
                    <span>Pay balance · ZMW {{ number_format($totalDues, 2) }}</span>
                </button>
            @endif

            @if (\App\Models\BusinessProfile::canAddProfile(auth()->id()))
                {{ $this->addBusinessAction }}
            @endif
        </div>
    </div>

    <x-filament::section>
        <x-slot name="heading">My businesses</x-slot>
        <x-slot name="description">Approval progress, fees and documents for each business you have registered.</x-slot>

        @if ($businesses->isEmpty())
            <div style="padding: 2.5rem 1rem; text-align: center;">
                <p style="font-size: 0.95rem; font-weight: 700;">No businesses registered yet</p>
                <p style="margin-top: 0.35rem; font-size: 0.82rem; color: #64748b;">
                    Register your first business to get your invoice, directory listing and membership certificate.
                </p>
                <div style="margin-top: 1.1rem;">
                    {{ $this->addBusinessAction }}
                </div>
            </div>
        @else
            <div class="liv-grid-2">
                @foreach ($businesses as $profile)
                    @php
                        $listed = $profile->isListed();
                        $v = $profile->verification_status ?: \App\Models\BusinessProfile::VERIFICATION_PENDING;
                        $pay = $profile->paymentApprovalState();
                        $changes = $v === \App\Models\BusinessProfile::VERIFICATION_CHANGES;
                        $invoice = $openInvoices->get($profile->id);
                        $vTone = match ($v) {
                            \App\Models\BusinessProfile::VERIFICATION_APPROVED => 'ok',
                            \App\Models\BusinessProfile::VERIFICATION_CHANGES => 'bad',
                            default => 'wait',
                        };
                        $pTone = match (true) {
                            $profile->isPaymentApproved() => 'ok',
                            $pay === \App\Models\BusinessProfile::PAYMENT_AWAITING => 'wait',
                            default => 'bad',
                        };
                    @endphp

                    <article class="liv-biz">
                        <header class="liv-biz-head">
                            @if ($profile->logo_url)
                                <img src="{{ $profile->logo_url }}" alt="" class="liv-biz-logo" />
                            @else
                                <img src="{{ \App\Support\Initials::avatar($profile->company_name) }}" alt="" class="liv-biz-logo" />
                            @endif
                            <div class="liv-biz-id">
                                <h3>{{ $profile->company_name }}</h3>
                                <p>{{ $profile->industry_sector ?: 'General business' }}@if ($profile->membershipTier) · {{ $profile->membershipTier->name }}@endif</p>
                            </div>
                            <span class="liv-biz-listed {{ $listed ? 'is-listed' : '' }}">{{ $listed ? 'Listed' : 'Not listed' }}</span>
                        </header>

                        <div class="liv-biz-chips">
                            <span class="liv-chip liv-chip--{{ $vTone }}">Details · {{ \App\Models\BusinessProfile::VERIFICATIONS[$v] ?? 'Under review' }}</span>
                            <span class="liv-chip liv-chip--{{ $pTone }}">Payment · {{ \App\Models\BusinessProfile::PAYMENT_STATES[$pay] ?? $pay }}</span>
                        </div>

                        @include('filament.member.cards.business-money', ['record' => $profile])

                        <footer class="liv-biz-actions">
                            @if ($profile->balance > 0 && ! $profile->hasPaymentAwaitingApproval())
                                <button
                                    type="button"
                                    data-profile-id="{{ $profile->id }}"
                                    data-invoice-id="{{ $invoice?->id }}"
                                    data-amount="{{ $profile->balance }}"
                                    data-business-name="{{ e($profile->company_name) }}"
                                    data-invoice-number="{{ e($invoice?->invoice_number ?? '') }}"
                                    onclick="window.openMakePaymentFromEl(this)"
                                    class="liv-btn-primary"
                                    style="border: 0; cursor: pointer;"
                                >Pay balance</button>
                            @endif

                            @if ($changes)
                                <a href="{{ \App\Filament\Member\Resources\MyBusinessResource::getUrl('edit', ['record' => $profile]) }}" class="liv-btn-primary" style="background: #d97706;">Make changes</a>
                            @endif

                            <a href="{{ \App\Filament\Member\Resources\MyBusinessResource::getUrl('view', ['record' => $profile]) }}" class="liv-btn-secondary">View</a>

                            @unless ($changes)
                                <a href="{{ \App\Filament\Member\Resources\MyBusinessResource::getUrl('edit', ['record' => $profile]) }}" class="liv-btn-secondary">Edit</a>
                            @endunless

                            <a href="{{ route('profile.business.invoice.download', $profile) }}" target="_blank" class="liv-btn-secondary">Invoice</a>

                            @if ($listed)
                                <a href="{{ route('profile.business.certificate.download', $profile) }}" target="_blank" class="liv-btn-secondary liv-btn-success">Certificate</a>
                            @endif
                        </footer>
                    </article>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
