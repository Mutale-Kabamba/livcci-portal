@php
    $service = app(\App\Services\Finance\ArrearsService::class);
    $rows = $this->getRows();
    $years = $service->years($rows);
    $summary = $service->summary($rows);
    $fmt = fn ($n) => number_format((float) $n, 2);
    $profileUrl = fn ($p) => \App\Filament\Resources\BusinessProfiles\BusinessProfileResource::getUrl('view', ['record' => $p]);
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__cards">
            <div class="livcci-fin__card">
                <div class="row"><span class="muted">Members in arrears</span><strong>{{ $summary['members'] }}</strong></div>
                <div class="row"><span class="muted">Total owed</span><strong class="bad">ZMW {{ $fmt($summary['total']) }}</strong></div>
                <div class="row"><span class="muted">Without a vote (16.2.1)</span><span>{{ $summary['no_vote'] }}</span></div>
                <div class="row"><span class="muted">On a Board payment plan</span><span>{{ $summary['on_plan'] }}</span></div>
            </div>
            <div class="livcci-fin__card">
                <div class="row"><span class="muted">Owed for this year</span><span>{{ $fmt($summary['buckets']['current']) }}</span></div>
                <div class="row"><span class="muted">Owed for last year</span><span>{{ $fmt($summary['buckets']['one_year']) }}</span></div>
                <div class="row"><span class="muted">Older</span><span class="{{ $summary['buckets']['older'] > 0 ? 'bad' : '' }}">{{ $fmt($summary['buckets']['older']) }}</span></div>
                <div class="row"><span class="muted">Membership receivables in the books</span><span>{{ $fmt($summary['ledger_receivables']) }}</span></div>
            </div>
            <div class="livcci-fin__card">
                @forelse ($summary['by_standing'] as $label => $s)
                    <div class="row"><span class="muted">{{ $label }} ({{ $s['members'] }})</span><span>{{ $fmt($s['amount']) }}</span></div>
                @empty
                    <span class="muted">Nobody is in arrears.</span>
                @endforelse
            </div>
        </div>

        <div class="livcci-fin__controls">
            <label><span>Search</span><input type="search" wire:model.live.debounce.400ms="search" placeholder="Business name"></label>
            <label><span>Standing</span>
                <select wire:model.live="standing">
                    <option value="">All</option>
                    @foreach (\App\Filament\Pages\ArrearsRegister::standingOptions() as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label style="display: flex; gap: .4rem; align-items: center"><input type="checkbox" wire:model.live="applicants"> <span>Include applicants who have never paid</span></label>
        </div>

        @if ($rows)
            <div style="overflow-x: auto">
                <table class="livcci-fin__table">
                    <thead>
                        <tr>
                            <th>Member</th><th>Standing</th>
                            @foreach ($years as $y)<th class="num">{{ $y }}</th>@endforeach
                            <th class="num">Total</th><th class="num">Days overdue</th><th>Last paid</th><th>Next step</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr wire:key="arrears-{{ $r['profile']->id }}">
                                <td><a class="link" href="{{ $profileUrl($r['profile']) }}">{{ $r['profile']->company_name }}</a><br><span class="muted">{{ $r['tier'] ?? '' }}</span></td>
                                <td>{{ $r['standing_label'] }}</td>
                                @foreach ($years as $y)<td class="num">{{ isset($r['years'][$y]) ? $fmt($r['years'][$y]) : '' }}</td>@endforeach
                                <td class="num"><strong>{{ $fmt($r['total']) }}</strong></td>
                                <td class="num {{ $r['days_overdue'] > 90 ? 'bad' : '' }}">{{ $r['days_overdue'] }}</td>
                                <td>{{ $r['last_paid']?->format('d M Y') ?? '-' }}</td>
                                <td class="muted">
                                    @if ($r['payment_plan_until']?->endOfDay()->isFuture())
                                        Payment plan to {{ $r['payment_plan_until']->format('d M Y') }}
                                    @elseif ($r['standing'] === \App\Models\BusinessProfile::STANDING_TERMINATED)
                                        {{ $r['can_write_off'] ? 'Reinstatement window passed: Board may remove' : 'Reinstate by ' . $r['reinstatement_deadline']?->format('d M Y') }}
                                    @elseif ($r['standing'] === \App\Models\BusinessProfile::STANDING_SUSPENDED)
                                        Suspended: terminated one month after notice
                                    @elseif ($r['suspends_after']->isFuture())
                                        Suspended if unpaid after {{ $r['suspends_after']->format('d M Y') }}
                                    @endif
                                </td>
                                <td>
                                    @if ($r['can_write_off'])
                                        <x-filament::button size="xs" color="danger" outlined wire:click="mountAction('writeOff', { profile: {{ $r['profile']->id }} })">Write off</x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="total">
                            <td colspan="2">Total</td>
                            @foreach ($years as $y)<td class="num">{{ $fmt(collect($rows)->sum(fn ($r) => $r['years'][$y] ?? 0)) }}</td>@endforeach
                            <td class="num">{{ $fmt($summary['total']) }}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="muted">The books' membership receivables also include registration fees, and invoices to applicants who are not yet members, so the two totals need not agree.</p>
        @else
            <p class="muted">No member owes subscriptions{{ $standing || $search ? ' matching these filters' : '' }}.</p>
        @endif
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
