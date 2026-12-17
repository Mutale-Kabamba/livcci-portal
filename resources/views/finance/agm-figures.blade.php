{{-- Figures for the Treasurer's AGM report. Expects $f (YearEndService::agmFigures) and $tableClass. --}}
@php
    $fmt = fn ($n) => $n === null ? '-' : ($n < 0 ? '(' . number_format(abs((float) $n), 0) . ')' : number_format((float) $n, 0));
    $pct = fn ($n) => $n === null ? '-' : number_format($n * 100, 1) . '%';
    $change = fn ($cur, $pri) => $pri ? number_format(($cur - $pri) / abs($pri) * 100, 0) . '%' : '-';
    $y = $f['year'];
    $streams = \App\Services\Finance\RevenueReportService::STREAMS;
    $cur = $f['streams'][$y];
    $pri = $f['streams'][$y - 1];
@endphp
<h3>1. Results for the year</h3>
<table class="{{ $tableClass }}">
    <thead><tr><th>ZMW</th><th class="num">{{ $y }}</th><th class="num">{{ $y - 1 }}</th><th class="num">Change</th></tr></thead>
    <tbody>
        <tr><td>Total income</td><td class="num">{{ $fmt($f['ie']['totals']['income']['current']) }}</td><td class="num">{{ $fmt($f['ie']['totals']['income']['prior']) }}</td><td class="num">{{ $change($f['ie']['totals']['income']['current'], $f['ie']['totals']['income']['prior']) }}</td></tr>
        <tr><td>Total expenditure</td><td class="num">{{ $fmt($f['ie']['totals']['expense']['current']) }}</td><td class="num">{{ $fmt($f['ie']['totals']['expense']['prior']) }}</td><td class="num">{{ $change($f['ie']['totals']['expense']['current'], $f['ie']['totals']['expense']['prior']) }}</td></tr>
        <tr class="total"><td>Surplus / (deficit)</td><td class="num">{{ $fmt($f['ie']['totals']['surplus']['current']) }}</td><td class="num">{{ $fmt($f['ie']['totals']['surplus']['prior']) }}</td><td></td></tr>
        <tr><td>Cash and bank at year end</td><td class="num">{{ $fmt($f['cash']['current']) }}</td><td class="num">{{ $fmt($f['cash']['prior']) }}</td><td class="num">{{ $change($f['cash']['current'], $f['cash']['prior']) }}</td></tr>
        <tr><td>Net assets (total funds)</td><td class="num">{{ $fmt($f['bs']['net_assets']['current']) }}</td><td class="num">{{ $fmt($f['bs']['net_assets']['prior']) }}</td><td class="num">{{ $change($f['bs']['net_assets']['current'], $f['bs']['net_assets']['prior']) }}</td></tr>
    </tbody>
</table>

<h3>2. Where our income came from (Strategic Plan target: 45% from non-dues sources by 2030)</h3>
<table class="{{ $tableClass }}">
    <thead><tr><th>ZMW</th><th class="num">{{ $y }}</th><th class="num">{{ $y - 1 }}</th></tr></thead>
    <tbody>
        <tr><td>Membership subscriptions and fees</td><td class="num">{{ $fmt($cur['dues']) }}</td><td class="num">{{ $fmt($pri['dues']) }}</td></tr>
        @foreach ($streams as $key => $label)
            <tr><td>{{ $label }}</td><td class="num">{{ $fmt($cur['streams'][$key]) }}</td><td class="num">{{ $fmt($pri['streams'][$key]) }}</td></tr>
        @endforeach
        <tr class="total"><td>Non-dues share of income</td><td class="num">{{ $pct($cur['share']) }}</td><td class="num">{{ $pct($pri['share']) }}</td></tr>
        <tr><td>Target for the year</td><td class="num">{{ $pct($cur['target']) }}</td><td class="num">{{ $pct($pri['target']) }}</td></tr>
    </tbody>
</table>

@if ($f['budget'])
    <h3>3. Against the approved budget ({{ $f['budget']['label'] }})</h3>
    <table class="{{ $tableClass }}">
        <thead><tr><th>ZMW</th><th class="num">Budget</th><th class="num">Actual</th><th class="num">Achieved</th></tr></thead>
        <tbody>
            @foreach (['income' => 'Income', 'expense' => 'Expenditure'] as $k => $label)
                <tr><td>{{ $label }}</td><td class="num">{{ $fmt($f['budget'][$k]['budget_year']) }}</td><td class="num">{{ $fmt($f['budget'][$k]['actual_ytd']) }}</td>
                    <td class="num">{{ $f['budget'][$k]['budget_year'] > 0 ? number_format($f['budget'][$k]['actual_ytd'] / $f['budget'][$k]['budget_year'] * 100, 0) . '%' : '-' }}</td></tr>
            @endforeach
        </tbody>
    </table>
@else
    <h3>3. Against the approved budget</h3>
    <p class="muted">No budget was approved for {{ $y }}.</p>
@endif

<h3>4. Membership and subscriptions</h3>
<table class="{{ $tableClass }}">
    <tbody>
        <tr><td>Members in good standing</td><td class="num">{{ $f['members']['good'] }}</td></tr>
        <tr><td>In arrears, without a vote</td><td class="num">{{ $f['members']['voting_suspended'] }}</td></tr>
        <tr><td>Suspended</td><td class="num">{{ $f['members']['suspended'] }}</td></tr>
        <tr><td>Honorary (life) members</td><td class="num">{{ $f['members']['honorary'] }}</td></tr>
        <tr class="total"><td>Subscription arrears owed ({{ $f['arrears']['members'] }} members)</td><td class="num">{{ $fmt($f['arrears']['total']) }}</td></tr>
    </tbody>
</table>
<p class="muted">Membership numbers and arrears are as at the date this report was printed.</p>

@if ($f['grants'])
    <h3>5. Grants and projects</h3>
    <table class="{{ $tableClass }}">
        <thead><tr><th>Project</th><th class="num">Awarded</th><th class="num">Received</th><th class="num">Spent</th><th class="num">Balance</th></tr></thead>
        <tbody>
            @foreach ($f['grants'] as $g)
                <tr><td>{{ $g['title'] }}<br><span class="muted">{{ $g['donor'] }} · {{ $g['status'] }}</span></td><td class="num">{{ $fmt($g['awarded']) }}</td><td class="num">{{ $fmt($g['received']) }}</td><td class="num">{{ $fmt($g['spent']) }}</td><td class="num">{{ $fmt($g['left']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif

<h3>{{ $f['grants'] ? 6 : 5 }}. Assets and audit</h3>
<table class="{{ $tableClass }}">
    <tbody>
        <tr><td>Property and equipment at book value</td><td class="num">{{ $fmt($f['assets']['register_nbv']) }}</td></tr>
        <tr><td>Audit</td><td class="num">{{ $f['audit'] ? $f['audit']['auditor'] . ', ' . $f['audit']['opinion'] . ' opinion, signed ' . $f['audit']['signed_on']?->format('j M Y') : 'Not yet audited' }}</td></tr>
    </tbody>
</table>
