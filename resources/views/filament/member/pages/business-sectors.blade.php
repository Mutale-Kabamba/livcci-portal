<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="liv-grid-2">
            @foreach ([
                ['Tourism & Hospitality', 'liv-card-accent', 'Supporting hotels, lodges, tour operators, and cultural heritage enterprises around Victoria Falls in maintaining world-class standards.'],
                ['Transport & Logistics', 'liv-card-accent-navy', 'Championing freight forwarders, transport fleets, and supply chain operators streamlining cross-border trade via Kazungula Bridge.'],
                ['Agriculture & Export', 'liv-card-accent', 'Assisting commercial farmers, agro-processors, and non-traditional exporters in expanding regional market reach and sustainability.'],
                ['Tech & Creative Services', 'liv-card-accent-gold', 'Backing Livingstone’s IT specialists, software developers, digital marketers, and creative studios powering local enterprises.'],
            ] as [$title, $accent, $desc])
                <div class="liv-card {{ $accent }}">
                    <div>
                        <h3 style="font-size: 1rem; font-weight: 700;">{{ $title }}</h3>
                        <p style="margin-top: 0.4rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">{{ $desc }}</p>
                    </div>
                    <div>
                        <a href="{{ \App\Filament\Member\Resources\DirectoryMemberResource::getUrl('index') }}" class="liv-btn-secondary" style="display: inline-flex; flex: none;">
                            Browse Directory Members →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="liv-grid-2">
            <x-filament::section>
                <x-slot name="heading">Business Development Services (BDS)</x-slot>
                <p style="font-size: 0.84rem; color: #64748b; line-height: 1.6;">
                    Mentorship, training, consultancy, market linkage facilitation, and digital tools helping member businesses improve operational efficiency and access new markets.
                </p>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Business Incubation Program</x-slot>
                <p style="font-size: 0.84rem; color: #64748b; line-height: 1.6;">
                    Shared infrastructure, specialized advisory, mentorship, and financing linkages supporting MSMEs and startups through their early growth stages.
                </p>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
