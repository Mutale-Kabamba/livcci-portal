@php
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Grant financial report</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 10.5px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; }
        .org { font-size: 15px; font-weight: bold; color: #1D2A68; }
        h2 { color: #1D2A68; font-size: 15px; margin: 16px 0 4px; }
        h3 { color: #1D2A68; font-size: 12px; margin: 14px 0 6px; }
        .grid td { padding: 3px 0; }
        .grid td.l { color: #6b7280; width: 40%; }
        .lines th { text-align: left; background: #1D2A68; color: #fff; padding: 6px 8px; font-size: 9.5px; }
        .lines td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; border-top: 2px solid #1D2A68; }
    </style>
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 40px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>

    <h2>Grant financial report</h2>
    <p class="muted">{{ $grant->title }} · {{ $grant->donor }}{{ $grant->reference ? ' · Ref. ' . $grant->reference : '' }} · as at {{ now()->format('d F Y') }}</p>

    <h3>Summary (ZMW)</h3>
    <table class="grid">
        <tr><td class="l">Grant period</td><td>{{ $grant->starts_on?->format('d M Y') ?? '-' }} to {{ $grant->ends_on?->format('d M Y') ?? '-' }}</td></tr>
        <tr><td class="l">Amount awarded</td><td>{{ $fmt($summary['awarded']) }}</td></tr>
        <tr><td class="l">Funds received</td><td>{{ $fmt($summary['received']) }}</td></tr>
        <tr><td class="l">Direct project costs</td><td>{{ $fmt($summary['direct_costs']) }}</td></tr>
        <tr><td class="l">Indirect admin fee ({{ $grant->admin_fee_rate }}%)</td><td>{{ $fmt($summary['admin_fee']) }}</td></tr>
        <tr><td class="l">Total expenditure</td><td>{{ $fmt($summary['total_costs']) }}</td></tr>
        <tr><td class="l"><strong>Balance of funds</strong></td><td><strong>{{ $fmt($summary['funds_left']) }}</strong></td></tr>
    </table>

    <h3>Budget against expenditure (ZMW)</h3>
    <table class="lines">
        <thead><tr><th>Budget line</th><th class="num">Budget</th><th class="num">Spent</th><th class="num">Remaining</th><th class="num">Used</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['label'] }}<br><span class="muted">{{ $row['account'] }}</span></td>
                    <td class="num">{{ $fmt($row['budget']) }}</td>
                    <td class="num">{{ $fmt($row['spent']) }}</td>
                    <td class="num">{{ $fmt($row['remaining']) }}</td>
                    <td class="num">{{ $row['budget'] > 0 ? number_format($row['spent'] / $row['budget'] * 100, 0) . '%' : '-' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td>Total</td>
                <td class="num">{{ $fmt(array_sum(array_column($rows, 'budget'))) }}</td>
                <td class="num">{{ $fmt(array_sum(array_column($rows, 'spent'))) }}</td>
                <td class="num">{{ $fmt(array_sum(array_column($rows, 'remaining'))) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table style="margin-top: 40px">
        <tr>
            <td style="width: 50%; padding-right: 20px"><div style="border-top: 1px solid #6b7280; padding-top: 3px">Treasurer</div></td>
            <td><div style="border-top: 1px solid #6b7280; padding-top: 3px">President / Chief Executive</div></td>
        </tr>
    </table>
</body>
</html>
