<x-filament-panels::page>
    <div class="liv-grid-2">
        @foreach ([
            ['1', 'liv-card-accent-navy', 'Strengthened Governance & Institutional Capacity', 'Build robust governance structures, enhance institutional systems, and develop a capable management team to ensure sustainable operations and member accountability.'],
            ['2', 'liv-card-accent', 'Enhanced Member Services & Value Proposition', 'Expand training programs, networking events, business development support, and market intelligence to maximize member value and retention.'],
            ['3', 'liv-card-accent-gold', 'Dynamic Advocacy & Strategic Partnerships', 'Strengthen advocacy efforts on behalf of members and deepen strategic partnerships with government and development partners for an enabling business climate.'],
            ['4', 'liv-card-accent', 'Financial Sustainability & Resource Mobilization', 'Diversify revenue streams, strengthen financial management, and mobilize grants and partnerships to ensure long-term Chamber sustainability.'],
            ['5', 'liv-card-accent-navy', 'Communication, Publicity & Research', 'Enhance digital communication channels, elevate Chamber visibility, conduct business research, and deliver timely market updates to members.'],
        ] as [$num, $accent, $title, $desc])
            <div class="liv-card {{ $accent }}">
                <div>
                    <x-filament::badge color="primary">Strategic Goal {{ $num }}</x-filament::badge>
                    <h3 style="margin-top: 0.65rem; font-size: 1rem; font-weight: 700; line-height: 1.35;">{{ $title }}</h3>
                    <p style="margin-top: 0.4rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">{{ $desc }}</p>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
