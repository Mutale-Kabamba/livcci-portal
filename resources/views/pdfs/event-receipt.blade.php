@php
    /** @var \App\Models\EventOrder $order */
    $event = $order->event;
    $tz = \App\Models\ChamberEvent::TZ;
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $paidAt = ($order->paid_at ?? now())->copy()->timezone($tz);
    $lines = $order->tickets->groupBy(fn ($t) => ($t->ticketType?->name ?? 'Ticket') . '|' . $t->price);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $order->receipt_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 11px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; }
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
        .items th { text-align: left; font-size: 9.5px; text-transform: uppercase; letter-spacing: 1px; color: #475569; background: #f8fafc; padding: 7px 10px; border: 1px solid #e5e7eb; }
        .items td { padding: 7px 10px; border: 1px solid #e5e7eb; }
        .items .r { text-align: right; }
        .items .total td { background: #1D2A68; color: #fff; font-weight: bold; }
        .note { margin-top: 18px; padding: 10px 12px; background: #f8fafc; border-left: 3px solid #F4B223; font-size: 9.5px; line-height: 1.55; color: #475569; }
        .foot { margin-top: 22px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 9px; color: #9ca3af; text-align: center; line-height: 1.5; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 62px; vertical-align: middle;">@if (filled($logo))<img src="{{ $logo }}" alt="LivCCI" style="width: 54px; height: 54px;">@endif</td>
            <td style="vertical-align: middle;">
                <div class="org">Livingstone Chamber of Commerce &amp; Industry</div>
                <div class="org-sub">Room 1, Old Civic Centre, Mosi-oa-Tunya Road · PO Box 4037, Livingstone<br>livcci2019@gmail.com · +260 977 105068 / +260 977 885959</div>
            </td>
            <td class="doc-title" style="vertical-align: middle;">
                <h1>RECEIPT</h1>
                <div class="no">{{ $order->receipt_number }}</div>
                <div class="muted">Issued {{ $paidAt->format('j M Y, H:i') }} CAT</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="rule-gold"></div>

    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="muted" style="font-size: 9.5px; text-transform: uppercase; letter-spacing: 1px;">Received from</div>
                <div style="font-size: 14px; font-weight: bold; margin-top: 3px;">{{ $order->buyer_name }}</div>
                <div class="muted" style="margin-top: 3px; line-height: 1.5;">
                    @if ($order->business){{ $order->business->company_name }}<br>@endif
                    {{ $order->buyer_email }}@if ($order->buyer_phone) · {{ $order->buyer_phone }}@endif
                </div>
            </td>
            <td style="vertical-align: top;">
                <div class="amount-box">
                    <div class="label">Amount received</div>
                    <div class="value">ZMW {{ number_format((float) $order->total, 2) }}</div>
                    <div style="margin-top: 8px;"><span class="stamp">PAID · {{ strtoupper($order->methodLabel()) }}</span></div>
                </div>
            </td>
        </tr>
    </table>

    <h3>Event</h3>
    <table class="grid">
        <tr><td class="k">Event</td><td class="v">{{ $event->title }}</td></tr>
        <tr><td class="k">When</td><td class="v">{{ $event->whenLabel() }}</td></tr>
        @if ($event->venue)<tr><td class="k">Venue</td><td class="v">{{ $event->venue }}</td></tr>@endif
        <tr><td class="k">Booking reference</td><td class="v mono">{{ $order->reference }}</td></tr>
    </table>

    <h3>Items</h3>
    <table class="items">
        <tr><th>Ticket</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Amount</th></tr>
        @foreach ($lines as $key => $group)
            @php [$name, $price] = explode('|', $key); @endphp
            <tr>
                <td>{{ $name }}<div class="muted" style="font-size: 9px;">{{ $group->pluck('attendee_name')->join(', ') }}</div></td>
                <td class="r">{{ $group->count() }}</td>
                <td class="r">ZMW {{ number_format((float) $price, 2) }}</td>
                <td class="r">ZMW {{ number_format((float) $price * $group->count(), 2) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="3">Total paid</td><td class="r">ZMW {{ number_format((float) $order->total, 2) }}</td></tr>
    </table>

    <h3>Payment</h3>
    <table class="grid">
        <tr><td class="k">Paid on</td><td class="v">{{ $paidAt->format('j M Y, H:i') }} CAT</td></tr>
        <tr><td class="k">Method</td><td class="v">{{ $order->methodLabel() }}</td></tr>
        @if ($order->payment_reference)<tr><td class="k">Payment reference</td><td class="v mono">{{ $order->payment_reference }}</td></tr>@endif
        @if ($order->receiver)<tr><td class="k">Received by</td><td class="v">{{ $order->receiver->name }}</td></tr>@endif
    </table>

    <div class="note">
        Your tickets and QR codes were emailed with this receipt. Printed tickets are available at the LivCCI office for a print fee.
        Thank you for supporting the Livingstone Chamber of Commerce &amp; Industry.
    </div>

    <div class="foot">Computer-generated receipt; no signature required. Receipt {{ $order->receipt_number }} · {{ $order->reference }}</div>
</body>
</html>
