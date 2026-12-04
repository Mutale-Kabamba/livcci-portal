<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="liv-grid-3">
            <div class="liv-card liv-card-accent-navy">
                <div>
                    <x-filament::badge color="info">Corporate</x-filament::badge>
                    <p style="margin-top: 0.75rem; font-size: 1.5rem; font-weight: 800;">
                        ZMW 2,000 – 6,000 <span style="font-size: 0.78rem; font-weight: 500; color: #64748b;">/ year</span>
                    </p>
                    <p style="margin-top: 0.45rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">
                        Ideal for established companies and large enterprises seeking maximum voting rights, board eligibility, priority event attendance, and directory prominence.
                    </p>
                </div>
            </div>

            <div class="liv-card liv-card-accent">
                <div>
                    <x-filament::badge color="success">Ordinary</x-filament::badge>
                    <p style="margin-top: 0.75rem; font-size: 1.5rem; font-weight: 800;">
                        ZMW 1,800 <span style="font-size: 0.78rem; font-weight: 500; color: #64748b;">/ year</span>
                    </p>
                    <p style="margin-top: 0.45rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">
                        Built for SMEs and established businesses — includes full voting rights, networking events, directory listing, and advocacy representation.
                    </p>
                </div>
            </div>

            <div class="liv-card liv-card-accent-gold">
                <div>
                    <x-filament::badge color="warning">Associate / Cooperative</x-filament::badge>
                    <p style="margin-top: 0.75rem; font-size: 1.5rem; font-weight: 800;">
                        ZMW 1,800 <span style="font-size: 0.78rem; font-weight: 500; color: #64748b;">/ year</span>
                    </p>
                    <p style="margin-top: 0.45rem; font-size: 0.82rem; color: #64748b; line-height: 1.55;">
                        Designed for startups, cooperatives, and emerging enterprises — event access, mentorship, directory listing, and market updates.
                    </p>
                </div>
            </div>
        </div>

        <x-filament::section>
            <x-slot name="heading">Included Member Benefits</x-slot>
            <x-slot name="description">Every active LiVCCI member receives access to these core Chamber programs.</x-slot>

            <div class="liv-grid-3">
                @foreach ([
                    ['Networking', 'Connect with business leaders, investors, and entrepreneurs across Livingstone.'],
                    ['Policy Advocacy', 'Representing member business interests with local and national government bodies.'],
                    ['Training & Development', 'Workshops, seminars, and capacity building tailored for growing enterprises.'],
                    ['Market Intelligence', 'Access regional business insights, trade updates, and sector reports.'],
                    ['Verified Directory', 'Public and member-only business directory listing with digital certificate.'],
                    ['Growth & Mentorship', 'Business Development Services (BDS) and incubation guidance.'],
                ] as [$title, $desc])
                    <div class="liv-metric-tile">
                        <div style="font-size: 0.88rem; font-weight: 700;">{{ $title }}</div>
                        <p style="margin-top: 0.3rem; font-size: 0.78rem; color: #64748b; line-height: 1.5;">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
