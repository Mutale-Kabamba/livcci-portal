@php
    $rows = $this->getRows();
    $fmt = fn ($n) => number_format((float) $n, 0);
    $pct = fn ($n) => $n === null ? '-' : number_format($n * 100, 1) . '%';
    $streams = \App\Services\Finance\RevenueReportService::STREAMS;
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <p class="muted">Strategic Plan 2027–2030: at least 45% of the Chamber's income from non-membership sources by 2030. Actual figures come from posted income; budget shares from each year's current budget.</p>

        <table class="livcci-fin__table">
            <thead>
                <tr><th>ZMW</th>@foreach ($rows as $r)<th class="num">{{ $r['year'] }}</th>@endforeach</tr>
            </thead>
            <tbody>
                <tr><td>Membership (dues) income</td>@foreach ($rows as $r)<td class="num">{{ $fmt($r['dues']) }}</td>@endforeach</tr>
                @foreach ($streams as $key => $label)
                    <tr><td>{{ $label }}</td>@foreach ($rows as $r)<td class="num">{{ $fmt($r['streams'][$key]) }}</td>@endforeach</tr>
                @endforeach
                <tr class="total"><td>Non-dues income</td>@foreach ($rows as $r)<td class="num">{{ $fmt($r['non_dues']) }}</td>@endforeach</tr>
                <tr class="total"><td>Total income</td>@foreach ($rows as $r)<td class="num">{{ $fmt($r['income']) }}</td>@endforeach</tr>
                <tr class="group"><td colspan="{{ count($rows) + 1 }}">Non-dues share of income</td></tr>
                <tr><td>Target</td>@foreach ($rows as $r)<td class="num">{{ $pct($r['target']) }}</td>@endforeach</tr>
                <tr><td>Budgeted</td>@foreach ($rows as $r)<td class="num">{{ $pct($r['budget_share']) }}</td>@endforeach</tr>
                <tr class="total">
                    <td>Actual</td>
                    @foreach ($rows as $r)
                        <td class="num {{ $r['share'] === null || $r['target'] === null ? '' : ($r['share'] >= $r['target'] ? 'good' : 'bad') }}">{{ $pct($r['share']) }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td>Progress to target</td>
                    @foreach ($rows as $r)
                        <td>
                            @if ($r['share'] !== null && $r['target'])
                                <div class="livcci-fin__bar"><span style="width: {{ min(100, $r['share'] / $r['target'] * 100) }}%"></span></div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        <p class="muted">Streams follow each income account's subtype in the chart of accounts (events, bds, grants; anything else counts as other).</p>
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
