<x-filament-panels::page>
    <div class="liv-grid-3">
        @foreach ([
            ['President', 'Banwell Mwila'],
            ['Vice President', 'Anthony Ranjan'],
            ['Vice President', 'Peggy M. Hamukoma'],
            ['Secretary', 'Peter Katebe'],
            ['Vice Secretary', 'Steven Mwiinga'],
            ['Treasurer', 'Kennedy Chaile'],
            ['Marketing Officer', 'Petronella Mbesha'],
            ['Membership Officer', 'Isaac Kapya'],
            ['Research Officer', 'Diana Chipasha'],
            ['Trustee', 'Nyambe Mwangala'],
            ['Trustee', 'Dickson Mwika'],
            ['Trustee', 'Ruth Hansen'],
        ] as [$role, $name])
            @php
                $initials = collect(explode(' ', $name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
            @endphp
            <div class="liv-card liv-card-accent">
                <div style="display: flex; align-items: center; gap: 0.9rem;">
                    <div class="liv-member-avatar" style="width: 2.85rem; height: 2.85rem; font-size: 0.85rem;">
                        {{ $initials }}
                    </div>
                    <div style="min-width: 0;">
                        <h3 style="font-size: 0.92rem; font-weight: 700; line-height: 1.25;">{{ $name }}</h3>
                        <span class="liv-skill-pill" style="margin-top: 0.3rem;">{{ $role }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
