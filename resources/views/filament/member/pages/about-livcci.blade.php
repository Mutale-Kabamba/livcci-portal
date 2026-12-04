<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <x-filament::section>
            <x-slot name="heading">Who We Are</x-slot>
            <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.86rem; color: #64748b; line-height: 1.65;">
                <p>
                    The Livingstone Chamber of Commerce and Industry (LiVCCI) is a vibrant, member-led organization representing businesses and entrepreneurs across diverse sectors in Livingstone and the Southern Region of Zambia.
                </p>
                <p>
                    With Livingstone's strategic position at the epicenter of tourism, cross-border trade, and agricultural commerce, the Chamber serves as a bridge between government, business, civil society, and international partners — amplifying the voice of business and building an enabling environment for enterprise success.
                </p>
            </div>
        </x-filament::section>

        <div class="liv-grid-2">
            <div class="liv-card liv-card-accent-navy">
                <div>
                    <x-filament::badge color="primary">Our Mission</x-filament::badge>
                    <p style="margin-top: 0.65rem; font-size: 0.85rem; color: #64748b; line-height: 1.6;">
                        To provide exceptional value to our members through proactive advocacy, strategic partnerships, and innovative business support services that promote economic growth and sustainable development in Livingstone.
                    </p>
                </div>
            </div>

            <div class="liv-card liv-card-accent">
                <div>
                    <x-filament::badge color="info">Our Vision</x-filament::badge>
                    <p style="margin-top: 0.65rem; font-size: 0.85rem; color: #64748b; line-height: 1.6;">
                        To be the most influential, sustainable, and member-driven Chamber of Commerce in Zambia, fostering a thriving and globally competitive business environment in Livingstone.
                    </p>
                </div>
            </div>
        </div>

        <x-filament::section>
            <x-slot name="heading">Chamber Secretariat Contact</x-slot>
            <div class="liv-grid-3">
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Address</div>
                    <div class="liv-inline-stat-val">PO Box 4037, Livingstone</div>
                </div>
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Email</div>
                    <div class="liv-inline-stat-val">livcci@yahoo.com</div>
                </div>
                <div class="liv-metric-tile">
                    <div class="liv-inline-stat-label">Telephone</div>
                    <div class="liv-inline-stat-val">+260 977 105068 / 885959</div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
