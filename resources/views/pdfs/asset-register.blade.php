@php
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset register</title>
    @include('pdfs.partials.finance-head')
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 36px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>

    <h2>Asset register</h2>
    <p class="muted">Assets in use as at {{ now()->format('d F Y') }} · depreciation charged to {{ $summary['last_run'] ? \Illuminate\Support\Carbon::parse($summary['last_run'])->format('d M Y') : '(not yet run)' }}</p>

    <table class="lines">
        <thead>
            <tr>
                <th>Tag</th><th>Asset</th><th>Location / held by</th><th>Bought</th>
                <th class="num">Cost</th><th class="num">Acc. depreciation</th><th class="num">Book value</th>
                <th>Insurance</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($assets->groupBy(fn ($a) => $a->categoryLabel()) as $category => $group)
                <tr class="group"><td colspan="8">{{ $category }}</td></tr>
                @foreach ($group as $a)
                    <tr>
                        <td>{{ $a->tag }}</td>
                        <td>{{ $a->name }}@if ($a->serial_number)<br><span class="muted">{{ $a->serial_number }}</span>@endif</td>
                        <td>{{ $a->location ?: '-' }}@if ($a->custodian)<br><span class="muted">{{ $a->custodian }}</span>@endif</td>
                        <td>{{ $a->acquired_on?->format('d M Y') }}</td>
                        <td class="num">{{ $fmt($a->cost) }}</td>
                        <td class="num">{{ $fmt($a->accumulatedDepreciation()) }}</td>
                        <td class="num">{{ $fmt($a->bookValue()) }}</td>
                        <td class="{{ in_array($a->insuranceState(), ['expired', 'due'], true) ? 'bad' : '' }}">
                            @if ($a->insurance_expires_on){{ $a->insurer }} to {{ $a->insurance_expires_on->format('d M Y') }}@else<span class="muted">Not insured</span>@endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="total">
                <td colspan="4">Total ({{ $assets->count() }} assets)</td>
                <td class="num">{{ $fmt($summary['register_cost']) }}</td>
                <td class="num">{{ $fmt($summary['register_depreciation']) }}</td>
                <td class="num">{{ $fmt($summary['register_nbv']) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <p class="muted" style="margin-top: 10px">
        Books (accounts 1500 / 1510): cost {{ $fmt($summary['ledger_cost']) }}, accumulated depreciation {{ $fmt($summary['ledger_depreciation']) }}.
        @if (abs($summary['cost_difference']) >= 0.01 || abs($summary['depreciation_difference']) >= 0.01)
            <span class="bad">The register differs from the books by {{ $fmt($summary['cost_difference']) }} (cost) and {{ $fmt($summary['depreciation_difference']) }} (depreciation).</span>
        @else
            The register agrees with the books.
        @endif
    </p>
</body>
</html>
