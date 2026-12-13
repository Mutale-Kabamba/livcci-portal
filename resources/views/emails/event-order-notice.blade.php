@php
    $heading = match ($kind) {
        'pay_at_office' => 'Your seats are held',
        'refunded' => 'Your refund has been recorded',
        default => 'Your booking was cancelled',
    };
@endphp
@include('emails.partials.event-shell-top', ['heading' => $heading])
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $order->buyer_name }},</p>
@if ($kind === 'pay_at_office')
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">We are holding <strong>{{ $order->tickets->count() }} seat(s)</strong> for you until <strong>{{ $order->expires_at?->timezone(\App\Models\ChamberEvent::TZ)->format('l, j F Y \a\t H:i') }}</strong>.</p>
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">To confirm, pay <strong>K{{ number_format((float) $order->total, 2) }}</strong> in cash at the LiVCCI office, or bring a bank deposit slip. Quote your booking reference <strong>{{ $order->reference }}</strong>. Your tickets, QR codes and receipt will be emailed as soon as the payment is recorded.</p>
@elseif ($kind === 'refunded')
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Your booking <strong>{{ $order->reference }}</strong> has been cancelled and a refund of <strong>K{{ number_format((float) $order->total, 2) }}</strong> was recorded ({{ \App\Models\EventOrder::REFUND_METHODS[$order->refund_method] ?? $order->refund_method }}). Your tickets no longer work.</p>
    @if ($order->refund_note)<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;color:#475569;">Note: {{ $order->refund_note }}</p>@endif
@else
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Your booking <strong>{{ $order->reference }}</strong> has been cancelled and its tickets no longer work. If you think this is a mistake, please contact the chamber.</p>
@endif
@include('emails.partials.event-details', ['event' => $event])
@include('emails.partials.event-shell-bottom')
