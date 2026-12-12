@php
    $who = $about['who_we_are'] ?? [];
    $mission = $about['mission'] ?? [];
    $vision = $about['vision'] ?? [];
    $initiatives = $about['key_initiatives'] ?? [];
    $hq = $about['headquarters'] ?? [];
@endphp
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <x-filament::section>
            <x-slot name="heading">{{ $who['title'] ?? 'Who We Are' }}</x-slot>
            <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.86rem; color: #64748b; line-height: 1.65;">
                <p>{{ $who['paragraph_one'] ?? '' }}</p>
                <p>{{ $who['paragraph_two'] ?? '' }}</p>
            </div>
        </x-filament::section>

        <div class="liv-grid-2">
            <div class="liv-card liv-card-accent-navy">
                <div>
                    <x-filament::badge color="primary">{{ $mission['title'] ?? 'Our Mission' }}</x-filament::badge>
                    <p style="margin-top: 0.65rem; font-size: 0.85rem; color: #64748b; line-height: 1.6;">{{ $mission['text'] ?? '' }}</p>
                </div>
            </div>
            <div class="liv-card liv-card-accent">
                <div>
                    <x-filament::badge color="info">{{ $vision['title'] ?? 'Our Vision' }}</x-filament::badge>
                    <p style="margin-top: 0.65rem; font-size: 0.85rem; color: #64748b; line-height: 1.6;">{{ $vision['text'] ?? '' }}</p>
                </div>
            </div>
        </div>

        @if (! empty($initiatives['items']))
            <x-filament::section>
                <x-slot name="heading">{{ $initiatives['title'] ?? 'What We Do' }}</x-slot>
                <div class="liv-grid-2">
                    @foreach ($initiatives['items'] as $item)
                        <div class="liv-metric-tile">
                            <div style="font-size: 0.88rem; font-weight: 700;">{{ $item['title'] }}</div>
                            <p style="margin-top: 0.3rem; font-size: 0.78rem; color: #64748b; line-height: 1.5;">{{ $item['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        @include('filament.member.pages.partials.governance-documents', ['documents' => $documents])

        <x-filament::section>
            <x-slot name="heading">Chamber Secretariat Contact</x-slot>
            <div class="liv-grid-3">
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Office</div>
                    <div class="liv-inline-stat-val">{{ $hq['address'] ?? '' }}</div>
                    <div style="font-size: 0.75rem; color: #64748b;">{{ $hq['postal'] ?? '' }}</div>
                </div>
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Email</div>
                    <div class="liv-inline-stat-val">{{ $hq['email'] ?? '' }}</div>
                </div>
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Telephone</div>
                    <div class="liv-inline-stat-val">{{ $hq['phone'] ?? '' }}</div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
