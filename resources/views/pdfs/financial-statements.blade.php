@php $logo = \App\Support\PdfAssets::logoDataUri('logo.png'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial statements {{ $fy->year }}</title>
    @include('pdfs.partials.finance-head')
    <style>
        body { font-size: 10.5px; }
        h3 { color: #1D2A68; font-size: 12px; margin: 16px 0 6px; }
        table.lines td { border-bottom: 1px solid #f3f4f6; }
        .stamp { border: 2px solid #b91c1c; color: #b91c1c; display: inline-block; padding: 3px 8px; font-weight: bold; letter-spacing: 1px; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 40px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>
    <h2>Financial statements · FY {{ $fy->year }}</h2>
    <p class="muted">
        @if ($fy->status === 'audited')
            Audited by {{ $fy->auditor_name }}; report signed {{ $fy->audit_signed_on?->format('j F Y') }} ({{ \App\Models\FinancialYear::OPINIONS[$fy->audit_opinion] ?? '' }} opinion).
        @else
            <span class="stamp">DRAFT · NOT AUDITED</span>
        @endif
        Prepared {{ now()->format('j F Y') }}. Amounts in Zambian Kwacha; figures in brackets are negative.
    </p>
    @include('finance.statements-tables', ['ie' => $ie, 'bs' => $bs, 'tableClass' => 'lines'])
    <p class="muted" style="margin-top: 14px">Prepared on the accrual basis. Membership subscriptions are recognised in the year they fall due; restricted grant funds are held as a liability until spent.</p>
</body>
</html>
