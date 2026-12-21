@php
    use App\Models\BusinessProfile;

    $service = app(\App\Services\Finance\ArrearsService::class);
    $rows = $this->getRows();
    $years = $service->years($rows);
    $summary = $service->summary($rows);
    $counts = $this->getStandingCounts();
    $fmt = fn ($n) => number_format((float) $n, 2);
    $profileUrl = fn ($p) => \App\Filament\Resources\BusinessProfiles\BusinessProfileResource::getUrl('view', ['record' => $p]);

    $buckets = [
        'current' => ['label' => 'This year', 'tone' => 'blue'],
        'one_year' => ['label' => 'Last year', 'tone' => 'amber'],
        'older' => ['label' => 'Older', 'tone' => 'red'],
    ];
    $bucketTotal = array_sum($summary['buckets']);
    $pct = fn ($v) => $bucketTotal > 0 ? round($v / $bucketTotal * 100, 1) : 0;

    $standingTone = [
        BusinessProfile::STANDING_VOTING_SUSPENDED => 'amber',
        BusinessProfile::STANDING_SUSPENDED => 'orange',
        BusinessProfile::STANDING_TERMINATED => 'red',
        BusinessProfile::STANDING_PENDING => 'gray',
    ];
    $chips = ['' => 'All'] + \App\Filament\Pages\ArrearsRegister::standingOptions();
@endphp
<x-filament-panels::page>
    <div class="livcci-fin livcci-arrears">

        {{-- Key figures --}}
        <div class="arr-kpis">
            <div class="arr-kpi arr-kpi--main">
                <span class="arr-kpi__label">Total owed</span>
                <strong class="arr-kpi__value {{ $summary['total'] > 0 ? 'is-bad' : '' }}">ZMW {{ $fmt($summary['total']) }}</strong>
                <span class="arr-kpi__hint">{{ $summary['members'] }} {{ \Illuminate\Support\Str::plural('member', $summary['members']) }} in arrears</span>
            </div>
            <div class="arr-kpi">
                <span class="arr-kpi__label">Without a vote</span>
                <strong class="arr-kpi__value">{{ $summary['no_vote'] }}</strong>
                <span class="arr-kpi__hint">Constitution 16.2.1</span>
            </div>
            <div class="arr-kpi">
                <span class="arr-kpi__label">On a payment plan</span>
                <strong class="arr-kpi__value">{{ $summary['on_plan'] }}</strong>
                <span class="arr-kpi__hint">Approved by the Board</span>
            </div>
            <div class="arr-kpi">
                <span class="arr-kpi__label">Receivables in the books</span>
                <strong class="arr-kpi__value">ZMW {{ $fmt($summary['ledger_receivables']) }}</strong>
                <span class="arr-kpi__hint" title="The books' membership receivables also include registration fees, and invoices to applicants who are not yet members, so the two totals need not agree.">Includes registration fees ⓘ</span>
            </div>
        </div>

        {{-- Ageing --}}
        @if ($bucketTotal > 0)
            <div class="arr-panel">
                <div class="arr-panel__head">
                    <span class="arr-panel__title">How old the arrears are</span>
                    <span class="muted">ZMW {{ $fmt($bucketTotal) }}</span>
                </div>
                <div class="arr-ageing" role="img" aria-label="Arrears by age">
                    @foreach ($buckets as $key => $b)
                        @if ($summary['buckets'][$key] > 0)
                            <span class="tone-{{ $b['tone'] }}" style="width: {{ $pct($summary['buckets'][$key]) }}%"></span>
                        @endif
                    @endforeach
                </div>
                <div class="arr-legend">
                    @foreach ($buckets as $key => $b)
                        <div class="arr-legend__item">
                            <span class="arr-dot tone-{{ $b['tone'] }}"></span>
                            <span class="muted">{{ $b['label'] }}</span>
                            <strong>{{ $fmt($summary['buckets'][$key]) }}</strong>
                            <span class="muted">{{ $pct($summary['buckets'][$key]) }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Filters --}}
        <div class="arr-filters">
            <div class="arr-search">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.45 4.39l3.08 3.08a.75.75 0 11-1.06 1.06l-3.08-3.08A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search business name" aria-label="Search business name">
            </div>
            <div class="arr-chips" role="group" aria-label="Filter by standing">
                @foreach ($chips as $key => $label)
                    @php $c = $counts[$key ?: '_all'] ?? null; @endphp
                    <button type="button" wire:click="$set('standing', '{{ $key }}')"
                        class="arr-chip {{ ($standing ?? '') === $key ? 'is-active' : '' }} {{ $key ? 'tone-' . ($standingTone[$key] ?? 'gray') : '' }}"
                        @disabled(! $c && $key && ($standing ?? '') !== $key)>
                        <span>{{ $label }}</span>
                        <span class="arr-chip__count">{{ $c['members'] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
            <label class="arr-toggle">
                <input type="checkbox" wire:model.live="applicants">
                <span>Include applicants who have never paid</span>
            </label>
        </div>

        {{-- Register --}}
        @if ($rows)
            <div class="arr-table-wrap">
                <table class="livcci-fin__table arr-table">
                    <thead>
                        <tr>
                            <th>Member</th><th>Standing</th>
                            @foreach ($years as $y)<th class="num">{{ $y }}</th>@endforeach
                            <th class="num">Total</th><th class="num">Overdue</th><th>Last paid</th><th>Next step</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            @php
                                $p = $r['profile'];
                                $days = $r['days_overdue'];
                                $onPlan = $r['payment_plan_until']?->endOfDay()->isFuture();
                                [$stepTone, $step] = match (true) {
                                    (bool) $onPlan => ['blue', 'Payment plan to ' . $r['payment_plan_until']->format('d M Y')],
                                    $r['standing'] === BusinessProfile::STANDING_TERMINATED && $r['can_write_off'] => ['red', 'Reinstatement window passed: Board may remove'],
                                    $r['standing'] === BusinessProfile::STANDING_TERMINATED => ['amber', 'Reinstate by ' . $r['reinstatement_deadline']?->format('d M Y')],
                                    $r['standing'] === BusinessProfile::STANDING_SUSPENDED => ['amber', 'Terminated one month after notice'],
                                    $r['suspends_after']->isFuture() => ['muted', 'Suspended if unpaid after ' . $r['suspends_after']->format('d M Y')],
                                    default => ['muted', null],
                                };
                            @endphp
                            <tr wire:key="arrears-{{ $p->id }}">
                                <td class="arr-member">
                                    <a class="link" href="{{ $profileUrl($p) }}">{{ $p->company_name }}</a>
                                    <span class="arr-sub">{{ collect([$r['tier'], $p->contact_email ?: $p->phone])->filter()->implode(' · ') }}</span>
                                </td>
                                <td><span class="arr-badge tone-{{ $standingTone[$r['standing']] ?? 'gray' }}">{{ $r['standing_label'] }}</span></td>
                                @foreach ($years as $y)
                                    <td class="num">@if (isset($r['years'][$y])){{ $fmt($r['years'][$y]) }}@else<span class="arr-empty">–</span>@endif</td>
                                @endforeach
                                <td class="num"><strong>{{ $fmt($r['total']) }}</strong></td>
                                <td class="num"><span class="arr-days {{ $days > 90 ? 'tone-red' : ($days > 30 ? 'tone-amber' : 'tone-gray') }}">{{ $days }} d</span></td>
                                <td class="arr-nowrap">{!! $r['last_paid'] ? e($r['last_paid']->format('d M Y')) : '<span class="muted">Never</span>' !!}</td>
                                <td>@if ($step)<span class="arr-step tone-{{ $stepTone }}">{{ $step }}</span>@endif</td>
                                <td class="arr-nowrap">
                                    @if ($r['can_write_off'])
                                        <x-filament::button size="xs" color="danger" outlined wire:click="mountAction('writeOff', { profile: {{ $p->id }} })">Write off</x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="total">
                            <td colspan="2">Total · {{ count($rows) }} {{ \Illuminate\Support\Str::plural('member', count($rows)) }}</td>
                            @foreach ($years as $y)<td class="num">{{ $fmt(collect($rows)->sum(fn ($r) => $r['years'][$y] ?? 0)) }}</td>@endforeach
                            <td class="num">{{ $fmt($summary['total']) }}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="arr-emptystate">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <strong>No member owes subscriptions{{ $standing || $search ? ' matching these filters' : '' }}.</strong>
                @if ($standing || $search)
                    <button type="button" class="link" wire:click="clearFilters">Clear filters</button>
                @endif
            </div>
        @endif
    </div>
    @include('filament.admin.finance.partials.report-styles')
    <style>
        .livcci-arrears { --arr-border: rgb(0 0 0 / .07); --arr-surface: #fff; --arr-soft: rgb(0 0 0 / .025); }
        .dark .livcci-arrears { --arr-border: rgb(255 255 255 / .09); --arr-surface: rgb(17 24 39); --arr-soft: rgb(255 255 255 / .03); }

        .livcci-arrears .tone-blue { --t: 37 99 235; }
        .livcci-arrears .tone-amber { --t: 217 119 6; }
        .livcci-arrears .tone-orange { --t: 234 88 12; }
        .livcci-arrears .tone-red { --t: 220 38 38; }
        .livcci-arrears .tone-gray { --t: 100 116 139; }
        .livcci-arrears .tone-muted { --t: 107 114 128; }

        .arr-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: .75rem; }
        .arr-kpi { display: grid; gap: .2rem; padding: 1rem 1.1rem; border-radius: .8rem; background: var(--arr-surface); box-shadow: 0 0 0 1px var(--arr-border); }
        .arr-kpi--main { background: linear-gradient(135deg, rgb(220 38 38 / .07), transparent 70%), var(--arr-surface); box-shadow: 0 0 0 1px rgb(220 38 38 / .18); }
        .arr-kpi__label { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: rgb(107 114 128); }
        .arr-kpi__value { font-size: 1.45rem; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
        .arr-kpi__value.is-bad { color: rgb(220 38 38); }
        .dark .arr-kpi__value.is-bad { color: rgb(248 113 113); }
        .arr-kpi__hint { font-size: .75rem; color: rgb(107 114 128); }

        .arr-panel { display: grid; gap: .65rem; padding: 1rem 1.1rem; border-radius: .8rem; background: var(--arr-surface); box-shadow: 0 0 0 1px var(--arr-border); }
        .arr-panel__head { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; }
        .arr-panel__title { font-weight: 600; }
        .arr-ageing { display: flex; gap: 2px; height: .7rem; border-radius: 9999px; overflow: hidden; background: rgb(0 0 0 / .06); }
        .arr-ageing span { background: rgb(var(--t)); min-width: 4px; }
        .arr-legend { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; font-size: .8rem; }
        .arr-legend__item { display: inline-flex; align-items: center; gap: .4rem; font-variant-numeric: tabular-nums; }
        .arr-dot { width: .6rem; height: .6rem; border-radius: 9999px; background: rgb(var(--t)); }

        .arr-filters { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
        .arr-search { position: relative; flex: 0 1 16rem; }
        .arr-search svg { position: absolute; left: .6rem; top: 50%; width: 1rem; height: 1rem; transform: translateY(-50%); color: rgb(156 163 175); pointer-events: none; }
        .arr-search input { width: 100%; padding: .45rem .7rem .45rem 2rem; border: 1px solid rgb(209 213 219); border-radius: .55rem; font-size: .85rem; background: var(--arr-surface); color: inherit; }
        .dark .arr-search input { border-color: rgb(255 255 255 / .15); }
        .arr-search input:focus { outline: 2px solid var(--primary-500); outline-offset: -1px; border-color: transparent; }
        .arr-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .arr-chip { --t: 100 116 139; display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .4rem .3rem .7rem; border-radius: 9999px; font-size: .78rem; font-weight: 600; color: rgb(75 85 99); background: var(--arr-surface); box-shadow: 0 0 0 1px var(--arr-border); cursor: pointer; transition: background-color .15s, box-shadow .15s; }
        .dark .arr-chip { color: rgb(209 213 219); }
        .arr-chip:hover:not(:disabled) { box-shadow: 0 0 0 1px rgb(var(--t) / .5); }
        .arr-chip:disabled { opacity: .45; cursor: default; }
        .arr-chip.is-active { color: rgb(var(--t)); background: rgb(var(--t) / .1); box-shadow: 0 0 0 1.5px rgb(var(--t) / .6); }
        .arr-chip:not([class*="tone-"]).is-active { --t: 29 42 104; }
        .dark .arr-chip:not([class*="tone-"]).is-active { --t: 165 180 252; }
        .arr-chip__count { min-width: 1.4rem; padding: .05rem .4rem; border-radius: 9999px; font-size: .7rem; text-align: center; background: rgb(var(--t) / .12); color: rgb(var(--t)); }
        .arr-toggle { display: inline-flex; align-items: center; gap: .45rem; margin-left: auto; font-size: .8rem; color: rgb(107 114 128); cursor: pointer; }

        .arr-table-wrap { overflow: auto; max-height: 70vh; border-radius: .8rem; box-shadow: 0 0 0 1px var(--arr-border); }
        .arr-table { box-shadow: none; border-radius: 0; }
        .dark .livcci-arrears .arr-table { box-shadow: none; }
        .arr-table thead th { position: sticky; top: 0; z-index: 1; background: var(--arr-surface); box-shadow: inset 0 -1px 0 var(--arr-border); white-space: nowrap; }
        .arr-table tbody tr { transition: background-color .12s; }
        .arr-table tbody tr:hover { background: var(--arr-soft); }
        .arr-table td { vertical-align: middle; }
        .arr-table tfoot td { position: sticky; bottom: 0; background: var(--arr-surface); box-shadow: inset 0 1px 0 rgb(0 0 0 / .12); font-weight: 700; }
        .dark .arr-table tfoot td { box-shadow: inset 0 1px 0 rgb(255 255 255 / .15); }
        .arr-member { min-width: 13rem; }
        .arr-member a { font-weight: 600; }
        .arr-sub { display: block; margin-top: .1rem; font-size: .74rem; color: rgb(107 114 128); }
        .arr-nowrap { white-space: nowrap; }
        .arr-empty { color: rgb(209 213 219); }
        .dark .arr-empty { color: rgb(75 85 99); }

        .arr-badge, .arr-days { display: inline-flex; align-items: center; padding: .12rem .55rem; border-radius: 9999px; font-size: .72rem; font-weight: 600; white-space: nowrap; color: rgb(var(--t)); background: rgb(var(--t) / .1); box-shadow: inset 0 0 0 1px rgb(var(--t) / .22); }
        .arr-days { font-variant-numeric: tabular-nums; }
        .arr-step { display: inline-block; font-size: .78rem; line-height: 1.35; color: rgb(var(--t)); }
        .arr-step:not(.tone-muted) { padding-left: .55rem; border-left: 2px solid rgb(var(--t) / .55); font-weight: 500; }
        .dark .livcci-arrears .tone-amber { --t: 251 191 36; }
        .dark .livcci-arrears .tone-orange { --t: 251 146 60; }
        .dark .livcci-arrears .tone-red { --t: 248 113 113; }
        .dark .livcci-arrears .tone-blue { --t: 96 165 250; }
        .dark .livcci-arrears .tone-gray { --t: 148 163 184; }

        .arr-emptystate { display: grid; justify-items: center; gap: .5rem; padding: 3rem 1rem; border-radius: .8rem; text-align: center; background: var(--arr-surface); box-shadow: 0 0 0 1px var(--arr-border); }
        .arr-emptystate svg { width: 2.5rem; height: 2.5rem; color: rgb(22 163 74); }
        .arr-emptystate button { font-size: .85rem; font-weight: 600; }
    </style>
</x-filament-panels::page>
