<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        @if (! empty($objective))
            <x-filament::section>
                <x-slot name="heading">{{ $objective['title'] ?? 'Overall Strategic Objective' }}</x-slot>
                <p style="font-size: 0.86rem; color: #64748b; line-height: 1.65;">{{ $objective['text'] ?? '' }}</p>
            </x-filament::section>
        @endif

        <div class="liv-grid-2">
            @foreach ($pillars as $pillar)
                <div class="liv-card {{ $pillar['is_cross_cutting'] ? 'liv-card-accent-gold' : ($loop->odd ? 'liv-card-accent-navy' : 'liv-card-accent') }}">
                    <div>
                        <x-filament::badge :color="$pillar['is_cross_cutting'] ? 'warning' : 'primary'">
                            {{ $pillar['is_cross_cutting'] ? 'Cross-cutting objective' : 'Pillar ' . $pillar['number'] }}
                        </x-filament::badge>
                        <h3 style="margin-top: 0.65rem; font-size: 1rem; font-weight: 700; line-height: 1.35;">{{ $pillar['title'] }}</h3>
                        <p style="margin-top: 0.2rem; font-size: 0.75rem; font-weight: 600; color: #94a3b8;">Objective: {{ $pillar['objective'] }}</p>
                        <p style="margin-top: 0.4rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">{{ $pillar['tagline'] }}</p>
                        <div style="margin-top: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: #64748b;">
                                <span>Progress</span><span>{{ $pillar['progress'] }}%</span>
                            </div>
                            <div style="margin-top: 0.25rem; height: 0.35rem; border-radius: 9999px; background: #f1f5f9;">
                                <div style="height: 0.35rem; border-radius: 9999px; background: #1876C3; width: {{ $pillar['progress'] }}%;"></div>
                            </div>
                        </div>
                        <a href="{{ route('strategic-goals.detail', ['slug' => $pillar['slug'], 'portal' => 1]) }}" style="display: inline-block; margin-top: 0.75rem; font-size: 0.78rem; font-weight: 700; color: #1876C3;">
                            Focus areas &amp; indicators →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @include('filament.member.pages.partials.governance-documents', ['documents' => $documents])
    </div>
</x-filament-panels::page>
