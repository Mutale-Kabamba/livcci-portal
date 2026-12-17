@php
    $grant = $getRecord();
    $service = app(\App\Services\Finance\GrantService::class);
    $s = $service->summary($grant);
    $rows = $service->budgetReport($grant);
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<div class="livcci-fin">
    <div class="livcci-fin__cards">
        <div class="livcci-fin__card">
            <div class="row"><span class="muted">Awarded</span><span>{{ $fmt($s['awarded']) }}</span></div>
            <div class="row"><span class="muted">Received</span><span>{{ $fmt($s['received']) }}</span></div>
            <div class="row"><span class="muted">Still to receive</span><span>{{ $fmt(max(0, $s['awarded'] - $s['received'])) }}</span></div>
        </div>
        <div class="livcci-fin__card">
            <div class="row"><span class="muted">Direct costs</span><span>{{ $fmt($s['direct_costs']) }}</span></div>
            <div class="row"><span class="muted">Admin fee charged</span><span>{{ $fmt($s['admin_fee']) }}</span></div>
            <div class="row"><strong>Total spent</strong><strong>{{ $fmt($s['total_costs']) }}</strong></div>
        </div>
        <div class="livcci-fin__card">
            <div class="row"><span class="muted">Funds left (received − spent)</span><span class="{{ $s['funds_left'] < 0 ? 'bad' : '' }}">{{ $fmt($s['funds_left']) }}</span></div>
            @if ($grant->is_restricted)
                <div class="row"><span class="muted">Income recognised</span><span>{{ $fmt($s['recognised']) }}</span></div>
                <div class="row"><span class="muted">Restricted funds held</span><span>{{ $fmt($s['unspent_restricted']) }}</span></div>
            @endif
        </div>
    </div>

    @if ($rows)
        <table class="livcci-fin__table">
            <thead><tr><th>Budget line</th><th>Account</th><th class="num">Budget</th><th class="num">Spent</th><th class="num">Remaining</th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="muted">{{ $row['account'] }}</td>
                        <td class="num">{{ $fmt($row['budget']) }}</td>
                        <td class="num">{{ $fmt($row['spent']) }}</td>
                        <td class="num {{ $row['remaining'] < 0 ? 'bad' : '' }}">{{ $fmt($row['remaining']) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="2">Total</td>
                    <td class="num">{{ $fmt(array_sum(array_column($rows, 'budget'))) }}</td>
                    <td class="num">{{ $fmt(array_sum(array_column($rows, 'spent'))) }}</td>
                    <td class="num">{{ $fmt(array_sum(array_column($rows, 'remaining'))) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <p class="muted">Add the project budget and charge payment vouchers to cost centre {{ $grant->costCentre?->code }} to see spending against it.</p>
    @endif
    <p class="muted">Charge project spending to cost centre <strong>{{ $grant->costCentre?->code }}</strong> on payment vouchers.</p>
</div>
@include('filament.admin.finance.partials.report-styles')
