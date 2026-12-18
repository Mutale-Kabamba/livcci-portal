@php
    $purchasable = collect($tiers)->where('class', '!=', 'honorary')->values();
    $tierStyles = [
        'tier-0' => ['top' => '#475569', 'bg' => 'rgba(241, 245, 249, 0.75)', 'border' => '#cbd5e1', 'price' => '#334155', 'check' => '#475569', 'badge' => 'gray'],
        'tier-1' => ['top' => '#0f766e', 'bg' => 'rgba(240, 253, 250, 0.85)', 'border' => '#99f6e4', 'price' => '#0f766e', 'check' => '#0d9488', 'badge' => 'success'],
        'tier-2' => ['top' => '#1876c3', 'bg' => 'rgba(239, 246, 255, 0.85)', 'border' => '#bfdbfe', 'price' => '#1876c3', 'check' => '#1876c3', 'badge' => 'info'],
        'tier-3' => ['top' => '#1d2a68', 'bg' => 'rgba(254, 252, 232, 0.85)', 'border' => '#fcd34d', 'price' => '#1d2a68', 'check' => '#d97706', 'badge' => 'warning'],
        'tier-4' => ['top' => '#5b21b6', 'bg' => 'rgba(245, 243, 255, 0.85)', 'border' => '#ddd6fe', 'price' => '#5b21b6', 'check' => '#7c3aed', 'badge' => 'primary'],
    ];
    $fallbackKeys = ['tier-0', 'tier-1', 'tier-2', 'tier-3', 'tier-4'];
@endphp
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="liv-grid-3">
            @foreach ($purchasable as $tier)
                @php
                    $style = $tierStyles[$tier['code'] ?? ''] ?? $tierStyles[$fallbackKeys[$loop->index % count($fallbackKeys)]];
                @endphp
                <div
                    class="liv-card"
                    style="background: {{ $style['bg'] }}; border: 1px solid {{ $style['border'] }}; border-top: 4px solid {{ $style['top'] }};"
                >
                    <div>
                        <x-filament::badge :color="$style['badge']">{{ $tier['name'] }}</x-filament::badge>
                        <p style="margin-top: 0.75rem; font-size: 1.5rem; font-weight: 800; color: {{ $style['price'] }};">
                            ZMW {{ number_format($tier['annual_fee']) }} <span style="font-size: 0.78rem; font-weight: 500; color: #64748b;">/ year</span>
                        </p>
                        <p style="margin-top: 0.2rem; font-size: 0.75rem; font-weight: 600; color: #64748b;">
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
                        <ul style="margin-top: 0.6rem; font-size: 0.78rem; color: #475569; line-height: 1.55; list-style: none; padding: 0;">
                            @foreach ($tier['benefits'] as $benefit)
                                <li><span style="color: {{ $style['check'] }}; font-weight: 700;">✓</span> {{ $benefit }}</li>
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
