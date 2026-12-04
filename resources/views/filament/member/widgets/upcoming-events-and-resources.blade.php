<x-filament-widgets::widget>
    @php
        $events = $this->getUpcomingEvents();
        $resourceItems = [
            ['icon' => '👥', 'title' => 'Member Directory', 'sub' => 'Connect with approved businesses', 'href' => \App\Filament\Member\Resources\DirectoryMemberResource::getUrl('index')],
            ['icon' => '🏅', 'title' => 'Membership Tiers', 'sub' => 'Subscriptions & included benefits', 'href' => \App\Filament\Member\Pages\MembershipTiers::getUrl()],
            ['icon' => '📊', 'title' => 'Business Sectors', 'sub' => 'Key industries & BDS support', 'href' => \App\Filament\Member\Pages\BusinessSectors::getUrl()],
            ['icon' => '🎯', 'title' => 'Strategic Goals', 'sub' => '2026–2030 Chamber roadmap', 'href' => \App\Filament\Member\Pages\StrategicGoals::getUrl()],
            ['icon' => '🏛', 'title' => 'Chamber Leadership', 'sub' => 'Elected Board of Directors', 'href' => \App\Filament\Member\Pages\ChamberLeadership::getUrl()],
            ['icon' => 'ℹ', 'title' => 'About LiVCCI', 'sub' => 'Mission, vision & secretariat', 'href' => \App\Filament\Member\Pages\AboutLivcci::getUrl()],
        ];
    @endphp

    <div class="liv-split-2-1">
        <!-- Upcoming Chamber Events -->
        <x-filament::section>
            <x-slot name="heading">Upcoming Chamber Events</x-slot>
            <x-slot name="description">Workshops, expos, networking meetings, and updates.</x-slot>
            <x-slot name="headerEnd">
                <x-filament::link :href="\App\Filament\Member\Resources\ChamberEventResource::getUrl('index')">
                    View All →
                </x-filament::link>
            </x-slot>

            @if ($events->isEmpty())
                <p style="padding: 1.75rem 0; text-align: center; font-size: 0.85rem; color: #64748b;">
                    No upcoming events scheduled at the moment.
                </p>
            @else
                <div>
                    @foreach ($events as $event)
                        @php
                            $date = \Illuminate\Support\Carbon::parse($event->event_date);
                        @endphp
                        <div class="liv-event-row">
                            <div class="liv-date-chip">
                                <div style="font-size: 1.05rem; font-weight: 800; line-height: 1;">{{ $date->format('d') }}</div>
                                <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.9; margin-top: 0.15rem;">
                                    {{ $date->format('M') }}
                                </div>
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                    <span style="font-size: 0.9rem; font-weight: 700;">{{ $event->title }}</span>
                                    @if ($event->type)
                                        <x-filament::badge color="info">{{ $event->type }}</x-filament::badge>
                                    @endif
                                </div>
                                @if ($event->description)
                                    <p style="margin-top: 0.25rem; font-size: 0.8rem; color: #64748b; line-height: 1.45;">
                                        {{ \Illuminate\Support\Str::limit($event->description, 140) }}
                                    </p>
                                @endif
                                @if ($event->external_link)
                                    <a
                                        href="{{ $event->external_link }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        style="display: inline-block; margin-top: 0.35rem; font-size: 0.78rem; font-weight: 600; color: #1876c3;"
                                    >
                                        Learn More →
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        <!-- Member Resources -->
        <x-filament::section>
            <x-slot name="heading">Member Resources</x-slot>
            <x-slot name="description">Quick access inside the portal.</x-slot>

            <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                @foreach ($resourceItems as $item)
                    <a href="{{ $item['href'] }}" class="liv-resource-link">
                        <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
                            <div class="liv-resource-icon">{{ $item['icon'] }}</div>
                            <div style="min-width: 0;">
                                <div style="font-size: 0.84rem; font-weight: 700; line-height: 1.2;">{{ $item['title'] }}</div>
                                <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.1rem;">{{ $item['sub'] }}</div>
                            </div>
                        </div>
                        <span style="color: #94a3b8; font-size: 0.85rem;">→</span>
                    </a>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
