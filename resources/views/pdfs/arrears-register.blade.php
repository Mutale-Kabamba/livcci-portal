@php
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subscription arrears register</title>
    @include('pdfs.partials.finance-head')
</head>
<body>
    @if (is_file($logo))<img src="{{ $logo }}" style="height: 36px; vertical-align: middle; margin-right: 8px">@endif
    <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>

    <h2>Subscription arrears register</h2>
    <p class="muted">As at {{ now()->format('d F Y') }} · Constitution 16.2 and 7.7.2</p>

    <table class="summary" style="width: auto; margin-bottom: 8px">
        <tr>
            <td>Members in arrears: <strong>{{ $summary['members'] }}</strong></td>
            <td>Total owed: <strong>ZMW {{ $fmt($summary['total']) }}</strong></td>
            <td>This year: {{ $fmt($summary['buckets']['current']) }}</td>
            <td>Last year: {{ $fmt($summary['buckets']['one_year']) }}</td>
            <td>Older: {{ $fmt($summary['buckets']['older']) }}</td>
            <td>Without a vote: {{ $summary['no_vote'] }}</td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Member</th><th>Category</th><th>Standing</th>
                @foreach ($years as $y)<th class="num">{{ $y }}</th>@endforeach
                <th class="num">Total</th><th class="num">Days overdue</th><th>Last paid</th><th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r['profile']->company_name }}</td>
                    <td>{{ $r['tier'] ?? '-' }}</td>
                    <td>{{ $r['standing_label'] }}</td>
                    @foreach ($years as $y)<td class="num">{{ isset($r['years'][$y]) ? $fmt($r['years'][$y]) : '' }}</td>@endforeach
                    <td class="num"><strong>{{ $fmt($r['total']) }}</strong></td>
                    <td class="num">{{ $r['days_overdue'] }}</td>
                    <td>{{ $r['last_paid']?->format('d M Y') ?? '-' }}</td>
                    <td>
                        @if ($r['payment_plan_until']?->endOfDay()->isFuture())Payment plan to {{ $r['payment_plan_until']->format('d M Y') }}@endif
                        @if ($r['reinstatement_deadline'])Reinstate by {{ $r['reinstatement_deadline']->format('d M Y') }}@endif
                    </td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="3">Total</td>
                @foreach ($years as $y)<td class="num">{{ $fmt(collect($rows)->sum(fn ($r) => $r['years'][$y] ?? 0)) }}</td>@endforeach
                <td class="num">{{ $fmt($summary['total']) }}</td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
    <p class="muted" style="margin-top: 8px">Membership receivables in the books: ZMW {{ $fmt($summary['ledger_receivables']) }} (also includes registration fees and invoices to applicants not yet members).</p>
</body>
</html>
