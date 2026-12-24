@php
    /** @var \App\Models\BusinessProfile $profile */
    /** @var \App\Models\BusinessPayment $payment */
    $online = $payment->gateway === 'lenco';
    $g = $payment->gatewayDetails();
    $paidAt = $g['completed_at'] ?? $payment->verified_at ?? \Illuminate\Support\Carbon::parse($payment->payment_date);
    $fee = (float) $profile->annual_fee;
    $paidToDate = (float) $profile->total_paid;
    $balance = $profile->balance;
    $dueDate = $profile->balance_due_date;
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $verifier = $payment->verifier?->name;
    // The app stores UTC; receipts show Livingstone time (CAT, UTC+2).
    $tz = 'Africa/Lusaka';
    $paidAt = $paidAt->copy()->timezone($tz);
    $issuedAt = ($payment->verified_at ?? now())->copy()->timezone($tz);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 11px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; }
        .head td { vertical-align: middle; }
        .org { font-size: 15px; font-weight: bold; color: #1D2A68; }
        .org-sub { font-size: 9.5px; color: #6b7280; line-height: 1.5; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 20px; letter-spacing: 2px; color: #1D2A68; }
        .doc-title .no { font-size: 11px; font-weight: bold; margin-top: 4px; }
        .rule { height: 4px; background: #1D2A68; margin: 14px 0 0; }
        .rule-gold { height: 2px; background: #F4B223; margin: 0 0 18px; }
        .amount-box { border: 1px solid #d1fae5; background: #ecfdf5; padding: 14px 16px; }
        .amount-box .label { font-size: 9.5px; text-transform: uppercase; letter-spacing: 1px; color: #047857; }
        .amount-box .value { font-size: 24px; font-weight: bold; color: #065f46; margin-top: 2px; }
        .stamp { display: inline-block; padding: 5px 10px; border: 1.5px solid #059669; color: #047857; font-weight: bold; font-size: 10px; letter-spacing: 1px; }
        h3 { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #1D2A68; margin: 20px 0 6px; }
        .grid td { padding: 6px 0; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .grid td.k { width: 38%; color: #6b7280; }
        .grid td.v { font-weight: bold; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 10px; }
        .summary td { padding: 7px 10px; border: 1px solid #e5e7eb; }
        .summary .k { background: #f8fafc; color: #475569; width: 60%; }
        .summary .v { text-align: right; font-weight: bold; }
        .summary .total .k, .summary .total .v { background: #1D2A68; color: #fff; }
        .note { margin-top: 18px; padding: 10px 12px; background: #f8fafc; border-left: 3px solid #F4B223; font-size: 9.5px; line-height: 1.55; color: #475569; }
        .foot { margin-top: 22px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 9px; color: #9ca3af; text-align: center; line-height: 1.5; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 62px;">
                @if (filled($logo))
                    <img src="{{ $logo }}" alt="LivCCI" style="width: 54px; height: 54px;">
                @endif
            </td>
            <td>
                <div class="org">Livingstone Chamber of Commerce &amp; Industry</div>
                <div class="org-sub">Room 1, Old Civic Centre, Mosi-oa-Tunya Road · PO Box 4037, Livingstone<br>livcci2019@gmail.com · +260 977 105068 / +260 977 885959</div>
            </td>
            <td class="doc-title">
                <h1>RECEIPT</h1>
                <div class="no">{{ $payment->receipt_number }}</div>
                <div class="muted">Issued {{ $issuedAt->format('j M Y, H:i') }} CAT</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="rule-gold"></div>

    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="muted" style="font-size: 9.5px; text-transform: uppercase; letter-spacing: 1px;">Received from</div>
                <div style="font-size: 14px; font-weight: bold; margin-top: 3px;">{{ $profile->company_name }}</div>
                <div class="muted" style="margin-top: 3px; line-height: 1.5;">
                    @if ($profile->membership_id) Member no. {{ $profile->membership_id }}<br>@endif
                    @if ($profile->tpin) TPIN {{ $profile->tpin }}<br>@endif
                    {{ $profile->contact_email }}
                </div>
            </td>
            <td style="vertical-align: top;">
                <div class="amount-box">
                    <div class="label">Amount received</div>
                    <div class="value">ZMW {{ number_format((float) $payment->amount, 2) }}</div>
                    <div style="margin-top: 8px;"><span class="stamp">{{ $online ? 'PAID · CONFIRMED BY LENCO' : 'PAID · APPROVED' }}</span></div>
                </div>
            </td>
        </tr>
    </table>

    <h3>Payment details</h3>
    <table class="grid">
        <tr><td class="k">For</td><td class="v">Annual membership subscription{{ $profile->membershipTier ? ' · ' . $profile->membershipTier->name : '' }}</td></tr>
        @if ($payment->invoice)
            <tr><td class="k">Invoice</td><td class="v mono">{{ $payment->invoice->invoice_number }}</td></tr>
        @endif
        <tr><td class="k">Paid on</td><td class="v">{{ $paidAt->format('j M Y, H:i') }} CAT</td></tr>
        <tr><td class="k">Method</td><td class="v">{{ $online ? 'Online via Lenco' . ($g['channel'] ? ' · ' . $g['channel'] : '') : ($payment->payment_method ?: 'Manual payment') }}</td></tr>
        @if ($online)
            @if ($g['provider'] || $g['account'])
                <tr><td class="k">{{ $g['channel'] === 'Card' ? 'Card' : 'Paid from' }}</td><td class="v">{{ trim(($g['provider'] ?? '') . ' ' . ($g['account'] ?? '')) }}@if ($g['account_name']) <span class="muted" style="font-weight: normal;">({{ $g['account_name'] }})</span>@endif</td></tr>
            @endif
            <tr><td class="k">Payment reference</td><td class="v mono">{{ $payment->gateway_reference }}</td></tr>
            @if ($g['lenco_reference'])
                <tr><td class="k">Lenco reference</td><td class="v mono">{{ $g['lenco_reference'] }}</td></tr>
            @endif
            @if ($g['transaction_id'])
                <tr><td class="k">Transaction ID</td><td class="v mono">{{ $g['transaction_id'] }}</td></tr>
            @endif
        @else
            @if ($payment->reference)
                <tr><td class="k">Reference</td><td class="v mono">{{ $payment->reference }}</td></tr>
            @endif
            @if ($verifier)
                <tr><td class="k">Approved by</td><td class="v">{{ $verifier }}</td></tr>
            @endif
        @endif
    </table>

    <h3>Account summary</h3>
    <table class="summary">
        <tr><td class="k">Annual fee</td><td class="v">ZMW {{ number_format($fee, 2) }}</td></tr>
        <tr><td class="k">Paid to date (including this payment)</td><td class="v">ZMW {{ number_format($paidToDate, 2) }}</td></tr>
        <tr class="total"><td class="k">Balance{{ $balance > 0 && $dueDate ? ' · due by ' . $dueDate->format('j M Y') : '' }}</td><td class="v">ZMW {{ number_format($balance, 2) }}</td></tr>
    </table>
    @if ($profile->subscription_expiry)
        <p class="muted" style="margin-top: 6px;">Membership paid up to {{ \Illuminate\Support\Carbon::parse($profile->subscription_expiry)->format('j M Y') }}@if ($profile->renewal_date) · next renewal {{ $profile->renewal_date->format('j M Y') }}@endif.</p>
    @endif

    <div class="note">
        @if ($online)
            This receipt was generated automatically when Lenco confirmed the payment. Quote the payment reference in any query about this transaction.
        @else
            This receipt was issued when the Secretariat approved the payment.
        @endif
        Thank you for supporting the Livingstone Chamber of Commerce &amp; Industry.
    </div>

    <div class="foot">
        Computer-generated receipt; no signature required. Receipt {{ $payment->receipt_number }} · {{ $profile->company_name }}
    </div>
</body>
</html>
