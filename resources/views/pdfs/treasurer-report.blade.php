@php $logo = \App\Support\PdfAssets::logoDataUri('logo.png'); $fy = $report->financialYear; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Treasurer's report {{ $fy->year }}</title>
    @include('pdfs.partials.finance-head')
    <style>
        body { font-size: 11px; line-height: 1.5; }
        h3 { color: #1D2A68; font-size: 12.5px; margin: 16px 0 6px; }
        p.narrative { margin: 0 0 8px; text-align: justify; }
        .stamp { border: 2px solid #b91c1c; color: #b91c1c; display: inline-block; padding: 2px 8px; font-weight: bold; letter-spacing: 1px; }
        .page-break { page-break-before: always; }
        .sign td { padding-top: 34px; width: 50%; }
    </style>
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 44px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>
    <h2>Treasurer's report to the Annual General Meeting</h2>
    <p class="muted">
        Financial year 1 January to 31 December {{ $fy->year }}
        @if ($report->presented_on) · AGM of {{ $report->presented_on->format('j F Y') }}@endif
        @if ($report->status !== 'final') · <span class="stamp">DRAFT</span>@endif
    </p>

    @foreach (\App\Models\TreasurerReport::SECTIONS as $key => $label)
        @if (filled($report->{$key}))
            <h3>{{ $label }}</h3>
            @foreach (preg_split('/\R{2,}/', trim($report->{$key})) as $para)
                <p class="narrative">{!! nl2br(e($para)) !!}</p>
            @endforeach
        @endif
    @endforeach

    <div class="page-break"></div>
    <h2>Financial summary</h2>
    @include('finance.agm-figures', ['f' => $f, 'tableClass' => 'lines'])
    @if (! $f['audit'])
        <p class="muted" style="margin-top: 10px">These figures are taken from the Chamber's books and have not yet been audited.</p>
    @endif

    <table class="sign" style="margin-top: 24px">
        <tr>
            <td>______________________________<br>{{ $report->presented_by ?: 'Honorary Treasurer' }}<br><span class="muted">Honorary Treasurer</span></td>
            <td>______________________________<br>Date</td>
        </tr>
    </table>
</body>
</html>
