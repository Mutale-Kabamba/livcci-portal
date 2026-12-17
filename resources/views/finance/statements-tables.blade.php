{{-- Income & Expenditure and Balance Sheet. Expects $ie, $bs, $tableClass. --}}
@php
    $fmt = fn ($n) => $n < 0 ? '(' . number_format(abs((float) $n), 2) . ')' : number_format((float) $n, 2);
    $y = $ie['year'];
@endphp
<h3>Income and expenditure statement for the {{ $ie['to']->isSameDay(\Illuminate\Support\Carbon::create($y, 12, 31)) ? 'year ended 31 December ' . $y : 'period 1 January to ' . $ie['to']->format('j F Y') }}</h3>
<table class="{{ $tableClass }}">
    <thead><tr><th>ZMW</th><th class="num">{{ $y }}</th><th class="num">{{ $y - 1 }}</th></tr></thead>
    <tbody>
        @foreach (['income' => 'Income', 'expense' => 'Expenditure'] as $type => $title)
            <tr class="group"><td colspan="3">{{ $title }}</td></tr>
            @foreach ($ie[$type] as $group)
                @if (count($group['lines']) === 1)
                    <tr><td>{{ $group['label'] }}@if ($group['lines'][0]['label'] !== $group['label'])<span class="muted"> · {{ $group['lines'][0]['label'] }}</span>@endif</td><td class="num">{{ $fmt($group['current']) }}</td><td class="num">{{ $fmt($group['prior']) }}</td></tr>
                @else
                    <tr><td><strong>{{ $group['label'] }}</strong></td><td></td><td></td></tr>
                    @foreach ($group['lines'] as $l)
                        <tr><td style="padding-left: 1.5em">{{ $l['label'] }}</td><td class="num">{{ $fmt($l['current']) }}</td><td class="num">{{ $fmt($l['prior']) }}</td></tr>
                    @endforeach
                    <tr><td style="padding-left: 1.5em" class="muted">Total {{ strtolower($group['label']) }}</td><td class="num">{{ $fmt($group['current']) }}</td><td class="num">{{ $fmt($group['prior']) }}</td></tr>
                @endif
            @endforeach
            <tr class="total"><td>Total {{ strtolower($title) }}</td><td class="num">{{ $fmt($ie['totals'][$type]['current']) }}</td><td class="num">{{ $fmt($ie['totals'][$type]['prior']) }}</td></tr>
        @endforeach
        <tr class="total"><td>Surplus / (deficit) for the {{ $ie['to']->month === 12 && $ie['to']->day === 31 ? 'year' : 'period' }}</td>
            <td class="num">{{ $fmt($ie['totals']['surplus']['current']) }}</td><td class="num">{{ $fmt($ie['totals']['surplus']['prior']) }}</td></tr>
    </tbody>
</table>

<h3>Balance sheet as at {{ $bs['at']->format('j F Y') }}</h3>
<table class="{{ $tableClass }}">
    <thead><tr><th>ZMW</th><th class="num">{{ $bs['at']->format('d M Y') }}</th><th class="num">{{ $bs['prior_at']->format('d M Y') }}</th></tr></thead>
    <tbody>
        @foreach (['non_current' => 'Non-current assets', 'current_assets' => 'Current assets'] as $key => $title)
            <tr class="group"><td colspan="3">{{ $title }}</td></tr>
            @foreach ($bs[$key]['lines'] as $l)
                <tr><td>{{ $l['label'] }}</td><td class="num">{{ $fmt($l['current']) }}</td><td class="num">{{ $fmt($l['prior']) }}</td></tr>
            @endforeach
            <tr><td class="muted">Total {{ strtolower($title) }}</td><td class="num">{{ $fmt($bs[$key]['current']) }}</td><td class="num">{{ $fmt($bs[$key]['prior']) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total assets</td><td class="num">{{ $fmt($bs['total_assets']['current']) }}</td><td class="num">{{ $fmt($bs['total_assets']['prior']) }}</td></tr>
        <tr class="group"><td colspan="3">Liabilities</td></tr>
        @foreach ($bs['liabilities']['lines'] as $l)
            <tr><td>{{ $l['label'] }}</td><td class="num">{{ $fmt($l['current']) }}</td><td class="num">{{ $fmt($l['prior']) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total liabilities</td><td class="num">{{ $fmt($bs['liabilities']['current']) }}</td><td class="num">{{ $fmt($bs['liabilities']['prior']) }}</td></tr>
        <tr class="total"><td>Net assets</td><td class="num">{{ $fmt($bs['net_assets']['current']) }}</td><td class="num">{{ $fmt($bs['net_assets']['prior']) }}</td></tr>
        <tr class="group"><td colspan="3">Represented by: funds</td></tr>
        @foreach ($bs['funds']['lines'] as $l)
            <tr><td>{{ $l['label'] }}</td><td class="num">{{ $fmt($l['current']) }}</td><td class="num">{{ $fmt($l['prior']) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total funds</td><td class="num">{{ $fmt($bs['funds']['current']) }}</td><td class="num">{{ $fmt($bs['funds']['prior']) }}</td></tr>
    </tbody>
</table>
@unless ($bs['balanced'])
    <p class="bad">Net assets and funds do not agree: check the trial balance.</p>
@endunless
