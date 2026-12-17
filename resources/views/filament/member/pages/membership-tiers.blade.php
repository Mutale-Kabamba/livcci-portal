@php
    $purchasable = collect($tiers)->where('class', '!=', 'honorary')->values();
    $accents = ['liv-card-accent-navy', 'liv-card-accent', 'liv-card-accent-gold'];
@endphp
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="liv-grid-3">
            @foreach ($purchasable as $tier)
                <div class="liv-card {{ $accents[$loop->index % 3] }}">
                    <div>
                        <x-filament::badge :color="$tier['class'] === 'chamber' ? 'info' : 'warning'">{{ $tier['name'] }}</x-filament::badge>
                        <p style="margin-top: 0.75rem; font-size: 1.5rem; font-weight: 800;">
                            ZMW {{ number_format($tier['annual_fee']) }} <span style="font-size: 0.78rem; font-weight: 500; color: #64748b;">/ year</span>
                        </p>
                        <p style="margin-top: 0.2rem; font-size: 0.75rem; font-weight: 600; color: #94a3b8;">
                            {{ $tier['class_label'] }}@if ($tier['employee_band']) · {{ $tier['employee_band'] }}@endif
                        </p>
                        @if (! empty($tier['max_event_delegates']) || array_key_exists('max_active_opportunities', $tier))
                            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.5rem;">
                                @if (! empty($tier['max_event_delegates']))
                                    <x-filament::badge color="gray">{{ $tier['max_event_delegates'] }} {{ $tier['max_event_delegates'] === 1 ? 'delegate' : 'delegates' }}/event</x-filament::badge>
                                @endif
                                <x-filament::badge color="gray">
                                    {{ $tier['max_active_opportunities'] === null ? 'Unlimited' : $tier['max_active_opportunities'] }} opportunities
                                </x-filament::badge>
                                @if (! empty($tier['max_business_profiles']))
                                    <x-filament::badge color="gray">{{ $tier['max_business_profiles'] }} {{ $tier['max_business_profiles'] === 1 ? 'business' : 'businesses' }}</x-filament::badge>
                                @endif
                                @if (($tier['directory_placement'] ?? 'standard') !== 'standard')
                                    <x-filament::badge color="success">{{ ucfirst($tier['directory_placement']) }} directory</x-filament::badge>
                                @endif
                            </div>
                        @endif
                        <ul style="margin-top: 0.6rem; font-size: 0.78rem; color: #64748b; line-height: 1.55; list-style: none; padding: 0;">
                            @foreach ($tier['benefits'] as $benefit)
                                <li>✓ {{ $benefit }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>

        <p style="font-size: 0.78rem; color: #64748b;">
            A one-time registration fee of ZMW {{ number_format($registrationFee) }} applies to new members. Members joining on or after 1 July are invoiced 50% for their first year.
        </p>

        @if (! empty($classes['items']))
            <x-filament::section>
                <x-slot name="heading">{{ $classes['title'] ?? 'Classes of Membership' }}</x-slot>
                <div class="liv-grid-3">
                    @foreach ($classes['items'] as $item)
                        <div class="liv-metric-tile">
                            <div style="font-size: 0.88rem; font-weight: 700;">{{ $item['title'] }}</div>
                            <p style="margin-top: 0.3rem; font-size: 0.78rem; color: #64748b; line-height: 1.5;">{{ $item['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        @if (! empty($rules['items']))
            <x-filament::section>
                <x-slot name="heading">{{ $rules['title'] ?? 'Subscriptions & Good Standing' }}</x-slot>
                <div class="liv-grid-2">
                    @foreach ($rules['items'] as $rule)
                        <div class="liv-metric-tile">
                            <div style="font-size: 0.82rem; font-weight: 700; color: #1876C3;">{{ $rule['title'] }}</div>
                            <p style="margin-top: 0.3rem; font-size: 0.78rem; color: #64748b; line-height: 1.5;">{{ $rule['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        @include('filament.member.pages.partials.governance-documents', ['documents' => $documents])
    </div>
</x-filament-panels::page>
