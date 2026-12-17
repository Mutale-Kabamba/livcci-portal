@php
    /** @var \App\Models\SalesInvoice $invoice */
    $logo = public_path('images/logo.png');
    $money = fn ($n) => number_format((float) $n, 2);
    $bank = \App\Models\BankAccount::where('is_active', true)->where('kind', 'bank')->whereNotNull('account_number')->first();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 10.5px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; }
        .org { font-size: 15px; font-weight: bold; color: #1D2A68; }
        .title { font-size: 20px; font-weight: bold; color: #1D2A68; text-align: right; }
        .lines th { text-align: left; background: #1D2A68; color: #fff; padding: 6px 8px; font-size: 9.5px; }
        .lines td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; }
        .grand td { font-size: 12px; font-weight: bold; border-top: 2px solid #1D2A68; }
        .box { border: 1px solid #e5e7eb; background: #f9fafb; padding: 10px 12px; margin-top: 16px; }
        .box h4 { margin: 0 0 6px; color: #1D2A68; }
        .stamp { display: inline-block; padding: 3px 8px; border: 1.5px solid; border-radius: 3px; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 60%">
                @if (is_file($logo))<img src="{{ $logo }}" style="height: 46px; vertical-align: middle; margin-right: 8px">@endif
                <span class="org">Livingstone Chamber of Commerce &amp; Industry</span>
            </td>
            <td class="title">INVOICE<br><span style="font-size: 12px">{{ $invoice->number }}</span>
                @if ($invoice->status === 'paid')<br><span class="stamp" style="color:#15803d;border-color:#15803d;font-size:10px">PAID</span>@endif
                @if ($invoice->status === 'void')<br><span class="stamp" style="color:#b91c1c;border-color:#b91c1c;font-size:10px">VOID</span>@endif
            </td>
        </tr>
    </table>

    <table style="margin-top: 18px">
        <tr>
            <td style="width: 55%; vertical-align: top">
                <span class="muted">Bill to</span><br>
                <strong>{{ $invoice->customer->name }}</strong><br>
                @if ($invoice->customer->contact_person){{ $invoice->customer->contact_person }}<br>@endif
                @if ($invoice->customer->address){{ $invoice->customer->address }}<br>@endif
                @if ($invoice->customer->email){{ $invoice->customer->email }}<br>@endif
                @if ($invoice->customer->tpin)TPIN {{ $invoice->customer->tpin }}@endif
            </td>
            <td style="vertical-align: top">
                <table>
                    <tr><td class="muted">Invoice date</td><td class="num">{{ $invoice->issue_date->format('d M Y') }}</td></tr>
                    <tr><td class="muted">Due date</td><td class="num">{{ $invoice->due_date->format('d M Y') }}</td></tr>
                    @if ($invoice->event)<tr><td class="muted">Event</td><td class="num">{{ $invoice->event->title }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    <table class="lines" style="margin-top: 16px">
        <thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Unit price (ZMW)</th><th class="num">Amount (ZMW)</th></tr></thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') }}</td>
                    <td class="num">{{ $money($line->unit_price) }}</td>
                    <td class="num">{{ $money($line->amount) }}</td>
                </tr>
            @endforeach
            <tr class="grand"><td colspan="3">Total</td><td class="num">{{ $money($invoice->total) }}</td></tr>
            @if ((float) $invoice->amount_paid > 0)
                <tr class="total"><td colspan="3">Paid</td><td class="num">({{ $money($invoice->amount_paid) }})</td></tr>
                <tr class="total"><td colspan="3">Balance due</td><td class="num">{{ $money($invoice->balance()) }}</td></tr>
            @endif
        </tbody>
    </table>

    @if ($invoice->notes)
        <p style="margin-top: 12px">{{ $invoice->notes }}</p>
    @endif

    <div class="box">
        <h4>How to pay</h4>
        @if ($bank)
            <p style="margin: 2px 0">Bank: {{ $bank->bank_name }}{{ $bank->branch ? ', ' . $bank->branch : '' }}</p>
            <p style="margin: 2px 0">Account name: Livingstone Chamber of Commerce and Industry</p>
            <p style="margin: 2px 0">Account number: {{ $bank->account_number }}</p>
        @else
            <p style="margin: 2px 0">Contact the Chamber secretariat for payment details.</p>
        @endif
        <p style="margin: 6px 0 0">Please quote <strong>{{ $invoice->number }}</strong> as the payment reference.</p>
    </div>
</body>
</html>
