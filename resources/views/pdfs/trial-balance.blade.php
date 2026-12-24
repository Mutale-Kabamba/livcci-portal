@php
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $fmt = fn ($n) => $n ? number_format((float) $n, 2) : '';
    $types = ['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Funds', 'income' => 'Income', 'expense' => 'Expenditure'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trial balance</title>
    @include('pdfs.partials.finance-head')
    <style>body { font-size: 10.5px; }</style>
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 36px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>
    <h2>Trial balance as at {{ $report['as_at']->format('j F Y') }}</h2>
    <p class="muted">{{ $fy->label() }} · {{ \App\Models\FinancialYear::STATUSES[$fy->status] ?? $fy->status }} · printed {{ now()->format('j M Y H:i') }}</p>
    <table class="lines">
        <thead><tr><th>Code</th><th>Account</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
        <tbody>
            @foreach (collect($report['rows'])->groupBy('type') as $type => $rows)
                <tr class="group"><td colspan="4">{{ $types[$type] ?? $type }}</td></tr>
                @foreach ($rows as $row)
                    <tr><td>{{ $row['account']?->code }}</td><td>{{ $row['account']?->name ?? $row['label'] }}</td><td class="num">{{ $fmt($row['debit']) }}</td><td class="num">{{ $fmt($row['credit']) }}</td></tr>
                @endforeach
            @endforeach
            <tr class="total"><td colspan="2">Total</td><td class="num">{{ number_format($report['debit'], 2) }}</td><td class="num">{{ number_format($report['credit'], 2) }}</td></tr>
        </tbody>
    </table>
    <p class="{{ $report['balanced'] ? 'muted' : 'bad' }}" style="margin-top: 8px">{{ $report['balanced'] ? 'Debits equal credits.' : 'The trial balance does not balance.' }}</p>
</body>
</html>
