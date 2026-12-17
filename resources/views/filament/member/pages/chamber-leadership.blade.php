<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @foreach ($groups as $group)
            <x-filament::section>
                <x-slot name="heading">{{ $group['title'] }}</x-slot>
                @if (empty($group['members']))
                    <p style="font-size: 0.85rem; color: #64748b; font-style: italic; margin: 0;">
                        {{ $group['empty_message'] ?? 'Awaiting appointment' }}
                    </p>
                @else
                <div class="liv-grid-3">
                    @foreach ($group['members'] as $member)
                        @php
                            $initials = collect(explode(' ', $member['name']))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                        @endphp
                        <div class="liv-card liv-card-accent">
                            <div style="display: flex; align-items: center; gap: 0.9rem;">
                                <div class="liv-member-avatar" style="width: 2.85rem; height: 2.85rem; font-size: 0.85rem;">
                                    {{ $initials }}
                                </div>
                                <div style="min-width: 0;">
                                    <h3 style="font-size: 0.92rem; font-weight: 700; line-height: 1.25;">{{ $member['name'] }}</h3>
                                    <span class="liv-skill-pill" style="margin-top: 0.3rem;">{{ $member['position'] }}</span>
                                    @if ($member['portfolio'])
                                        <div style="margin-top: 0.2rem; font-size: 0.72rem; color: #64748b;">{{ $member['portfolio'] }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @endif
            </x-filament::section>
        @endforeach

        @if (! empty($committees))
            <x-filament::section>
                <x-slot name="heading">Board Sub-Committees</x-slot>
                <x-slot name="description">Established by the Board under Constitution §11. Chairpersons are appointed by the President in consultation with the Board.</x-slot>
                <div class="liv-grid-2">
                    @foreach ($committees as $committee)
                        <div class="liv-metric-tile">
                            <div style="font-size: 0.88rem; font-weight: 700;">{{ $committee['name'] }}</div>
                            <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 0.1rem;">Chairperson: {{ $committee['chairperson'] ?: 'To be appointed' }}</div>
                            <p style="margin-top: 0.3rem; font-size: 0.78rem; color: #64748b; line-height: 1.5;">{{ $committee['terms_of_reference'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        @if (! empty($terms['items']))
            <x-filament::section>
                <x-slot name="heading">{{ $terms['title'] ?? 'Terms of Office' }}</x-slot>
                <ul style="list-style: disc; padding-left: 1.2rem; font-size: 0.84rem; color: #64748b; line-height: 1.7;">
                    @foreach ($terms['items'] as $term)
                        <li>{{ $term }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
