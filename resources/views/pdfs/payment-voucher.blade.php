@php
    /** @var \App\Models\PaymentVoucher $voucher */
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $money = fn ($n) => number_format((float) $n, 2);
    $tz = 'Africa/Lusaka';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment voucher {{ $voucher->number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 10.5px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; }
        .org { font-size: 15px; font-weight: bold; color: #1D2A68; }
        .title { font-size: 17px; font-weight: bold; color: #1D2A68; text-align: right; }
        .box { border: 1px solid #d1d5db; border-radius: 4px; padding: 8px 10px; margin-top: 12px; }
        .grid td { padding: 3px 0; vertical-align: top; }
        .grid td.l { width: 28%; color: #6b7280; }
        .lines th { text-align: left; background: #1D2A68; color: #fff; padding: 6px 8px; font-size: 9.5px; }
        .lines td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; border-top: 2px solid #1D2A68; }
        .sign td { width: 25%; padding: 26px 6px 4px; vertical-align: bottom; }
        .sign .line { border-top: 1px solid #6b7280; padding-top: 3px; font-size: 9px; color: #374151; }
        .stamp { display: inline-block; padding: 3px 8px; border: 1.5px solid; border-radius: 3px; font-weight: bold; font-size: 10px; }
        .paid { color: #15803d; border-color: #15803d; }
        .void { color: #b91c1c; border-color: #b91c1c; }
        .pending { color: #b45309; border-color: #b45309; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 60%">
                @if (is_file($logo))<img src="{{ $logo }}" style="height: 46px; vertical-align: middle; margin-right: 8px">@endif
                <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>
            </td>
            <td class="title">
                PAYMENT VOUCHER<br>
                <span style="font-size: 12px">{{ $voucher->number }}</span><br>
                <span class="stamp {{ $voucher->status === 'paid' ? 'paid' : ($voucher->status === 'void' || $voucher->status === 'cancelled' ? 'void' : 'pending') }}">
                    {{ strtoupper(\App\Models\PaymentVoucher::STATUSES[$voucher->status] ?? $voucher->status) }}
                </span>
            </td>
        </tr>
    </table>

    <div class="box">
        <table class="grid">
            <tr><td class="l">Date</td><td>{{ $voucher->voucher_date->format('d F Y') }}</td></tr>
            <tr><td class="l">Pay to</td><td><strong>{{ $voucher->payee->name }}</strong>{{ $voucher->payee->tpin ? ' · TPIN ' . $voucher->payee->tpin : '' }}</td></tr>
            @if ($voucher->payee->bank_account_number || $voucher->payee->mobile_money_number)
                <tr><td class="l">Payee account</td><td>{{ trim($voucher->payee->bank_name . ' ' . $voucher->payee->bank_branch . ' ' . $voucher->payee->bank_account_number) }}{{ $voucher->payee->mobile_money_number ? ' · Mobile money ' . $voucher->payee->mobile_money_number : '' }}</td></tr>
            @endif
            <tr><td class="l">Being payment for</td><td>{{ $voucher->description }}</td></tr>
            <tr><td class="l">Payee's invoice</td><td>{{ $voucher->payee_invoice_ref ?: '-' }}</td></tr>
            <tr><td class="l">Paid from</td><td>{{ $voucher->bankAccount->label() }}</td></tr>
            @if ($voucher->board_resolution_ref)
                <tr><td class="l">Board resolution</td><td>{{ $voucher->board_resolution_ref }}</td></tr>
            @endif
            @if ($voucher->paid_on)
                <tr><td class="l">Paid</td><td>{{ $voucher->paid_on->format('d F Y') }} · {{ \App\Models\PaymentVoucher::METHODS[$voucher->payment_method] ?? $voucher->payment_method }} {{ $voucher->payment_reference }}{{ $voucher->journalEntry ? ' · Journal ' . $voucher->journalEntry->number : '' }}</td></tr>
            @endif
        </table>
    </div>

    <table class="lines" style="margin-top: 14px">
        <thead><tr><th>Account</th><th>Cost centre</th><th>Detail</th><th class="num">Amount (ZMW)</th></tr></thead>
        <tbody>
            @foreach ($voucher->lines as $line)
                <tr>
                    <td>{{ $line->account?->label() }}</td>
                    <td>{{ $line->costCentre?->code ?? '-' }}</td>
                    <td>{{ $line->description ?: '-' }}</td>
                    <td class="num">{{ $money($line->amount) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="3">Total</td><td class="num">{{ $money($voucher->amount) }}</td></tr>
        </tbody>
    </table>

    <table class="sign" style="margin-top: 18px">
        <tr>
            <td><div class="line">Prepared by: {{ $voucher->preparer?->name }}</div></td>
            <td><div class="line">Approved by: {{ $voucher->approver?->name }}{{ $voucher->approved_at ? ' · ' . $voucher->approved_at->timezone($tz)->format('d M Y') : '' }}</div></td>
            <td><div class="line">Signatory: {{ $voucher->signatoryOne?->name }}</div></td>
            <td><div class="line">Signatory: {{ $voucher->signatoryTwo?->name }}</div></td>
        </tr>
        <tr>
            <td colspan="2"><div class="line">Received by (payee) — name, signature &amp; date</div></td>
            <td colspan="2"><div class="line">ID / NRC no.</div></td>
        </tr>
    </table>

    <p class="muted" style="margin-top: 16px; font-size: 8.5px">Printed {{ now()->timezone($tz)->format('d M Y H:i') }}. Payments require two authorised signatories under the LivCCI Constitution.</p>
</body>
</html>
