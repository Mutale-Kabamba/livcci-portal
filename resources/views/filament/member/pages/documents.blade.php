<x-filament-panels::page>
    @php
        $memberDocs = $this->getMemberDocuments();
        $chamberDocs = $this->getChamberDocuments();
        $memberCategories = ['All', 'Invoice', 'Receipt', 'Quotation', 'Company Document'];
        $chamberCategories = ['All', 'Minutes', 'Form', 'Policy', 'Other Document'];
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <!-- Minimalistic Switcher & Category Filter Bar -->
        <div class="liv-card" style="padding: 0.75rem 1rem; flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                <button
                    type="button"
                    wire:click="setTab('member')"
                    class="{{ $activeTab === 'member' ? 'liv-btn-primary' : 'liv-btn-secondary' }}"
                    style="flex: none; padding: 0.5rem 0.9rem;"
                >
                    My Documents
                    <span style="opacity: 0.85; font-size: 0.72rem;">({{ count($memberDocs) }})</span>
                </button>
                <button
                    type="button"
                    wire:click="setTab('chamber')"
                    class="{{ $activeTab === 'chamber' ? 'liv-btn-primary' : 'liv-btn-secondary' }}"
                    style="flex: none; padding: 0.5rem 0.9rem;"
                >
                    Chamber Documents
                    <span style="opacity: 0.85; font-size: 0.72rem;">({{ $chamberDocs->count() }})</span>
                </button>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                @if ($activeTab === 'member')
                    @foreach ($memberCategories as $cat)
                        <button
                            type="button"
                            wire:click="setMemberCategory('{{ $cat }}')"
                            style="padding: 0.28rem 0.7rem; border-radius: 9999px; font-size: 0.73rem; font-weight: 600; cursor: pointer; border: 1px solid {{ $memberCategory === $cat ? '#1876c3' : 'var(--livcci-border)' }}; background: {{ $memberCategory === $cat ? '#1876c3' : 'transparent' }}; color: {{ $memberCategory === $cat ? '#ffffff' : '#64748b' }};"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                @else
                    @foreach ($chamberCategories as $cat)
                        <button
                            type="button"
                            wire:click="setChamberCategory('{{ $cat }}')"
                            style="padding: 0.28rem 0.7rem; border-radius: 9999px; font-size: 0.73rem; font-weight: 600; cursor: pointer; border: 1px solid {{ $chamberCategory === $cat ? '#1d2a68' : 'var(--livcci-border)' }}; background: {{ $chamberCategory === $cat ? '#1d2a68' : 'transparent' }}; color: {{ $chamberCategory === $cat ? '#ffffff' : '#64748b' }};"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Minimalistic Icon Table: My Documents -->
        @if ($activeTab === 'member')
            <div class="liv-doc-table-wrap">
                @if (count($memberDocs) === 0)
                    <div style="padding: 3rem 1rem; text-align: center;">
                        <p style="font-size: 0.9rem; font-weight: 700;">No documents in this category</p>
                        <p style="margin-top: 0.25rem; font-size: 0.78rem; color: #64748b;">
                            Your invoices, receipts, quotations, and uploaded company files appear here automatically.
                        </p>
                    </div>
                @else
                    <table class="liv-doc-table">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Category</th>
                                <th>Business</th>
                                <th>Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($memberDocs as $doc)
                                @php
                                    $iconClass = match ($doc['category']) {
                                        'Invoice' => 'liv-doc-icon-blue',
                                        'Receipt' => 'liv-doc-icon-green',
                                        'Quotation' => 'liv-doc-icon-amber',
                                        default => 'liv-doc-icon-slate',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.8rem; min-width: 14rem;">
                                            <span class="liv-doc-icon {{ $iconClass }}">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                </svg>
                                            </span>
                                            <div style="min-width: 0;">
                                                <div style="font-weight: 700; line-height: 1.3;">{{ $doc['title'] }}</div>
                                                <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.1rem;">{{ $doc['meta'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <x-filament::badge :color="$doc['badge_color']">{{ $doc['category'] }}</x-filament::badge>
                                    </td>
                                    <td style="font-weight: 500; color: #475569;">
                                        {{ $doc['business'] }}
                                    </td>
                                    <td style="color: #64748b; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        {{ $doc['date'] ?: '—' }}
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ $doc['url'] }}" target="_blank" rel="noopener noreferrer" class="liv-icon-download-btn">
                                            <svg style="width: 0.9rem; height: 0.9rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Download
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @else
            <!-- Minimalistic Icon Table: Chamber Documents -->
            <div class="liv-doc-table-wrap">
                @if ($chamberDocs->isEmpty())
                    <div style="padding: 3rem 1rem; text-align: center;">
                        <p style="font-size: 0.9rem; font-weight: 700;">No Chamber documents published yet</p>
                        <p style="margin-top: 0.25rem; font-size: 0.78rem; color: #64748b;">
                            Meeting minutes, official forms, policies, and Chamber publications will appear here.
                        </p>
                    </div>
                @else
                    <table class="liv-doc-table">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Category</th>
                                <th>Source</th>
                                <th>Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chamberDocs as $doc)
                                @php
                                    $iconClass = match ($doc->category) {
                                        'Minutes' => 'liv-doc-icon-navy',
                                        'Form' => 'liv-doc-icon-blue',
                                        'Policy' => 'liv-doc-icon-amber',
                                        default => 'liv-doc-icon-slate',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.8rem; min-width: 14rem;">
                                            <span class="liv-doc-icon {{ $iconClass }}">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                                </svg>
                                            </span>
                                            <div style="min-width: 0;">
                                                <div style="font-weight: 700; line-height: 1.3;">{{ $doc->title }}</div>
                                                @if ($doc->description)
                                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.1rem;">
                                                        {{ \Illuminate\Support\Str::limit($doc->description, 85) }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <x-filament::badge color="primary">{{ $doc->category }}</x-filament::badge>
                                    </td>
                                    <td style="font-weight: 500; color: #475569;">
                                        Chamber Secretariat
                                    </td>
                                    <td style="color: #64748b; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        {{ ($doc->document_date ?? $doc->created_at)?->format('d M Y') ?: '—' }}
                                    </td>
                                    <td style="text-align: right;">
                                        @if ($this->canAccessChamberDocument($doc))
                                            <a
                                                href="{{ \App\Support\PublicFile::url($doc->file_path) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="liv-icon-download-btn"
                                            >
                                                <svg style="width: 0.9rem; height: 0.9rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                Download
                                            </a>
                                        @else
                                            @php $requiredTiers = $doc->requiredTierNames(); @endphp
                                            <span
                                                title="Available to: {{ implode(', ', $requiredTiers) }}"
                                                style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.65rem; border-radius: 0.5rem; font-size: 0.72rem; font-weight: 600; background: rgba(100, 116, 139, 0.12); color: #64748b;"
                                            >
                                                <svg style="width: 0.85rem; height: 0.85rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                </svg>
                                                {{ $requiredTiers ? $requiredTiers[0] . (count($requiredTiers) > 1 ? '+' : '') : 'Tier Restricted' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
