@php
    $valid = $tickets->where('status', \App\Models\EventTicket::STATUS_VALID);
    $waitlisted = $valid->isEmpty();
    $heading = $promoted ? 'A seat has opened up for you' : ($waitlisted ? 'You are on the waitlist' : ($valid->count() > 1 ? 'Your tickets are ready' : 'Your ticket is ready'));
    $greet = $forAttendee || $promoted ? ($tickets->first()?->attendee_name ?? $order->buyer_name) : $order->buyer_name;
@endphp
@include('emails.partials.event-shell-top', ['heading' => $heading])
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $greet }},</p>
@if ($promoted)
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Good news: a seat became available and it is now yours. Your ticket is below and attached.</p>
@elseif ($waitlisted)
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">The event is fully booked, so you are on the waitlist. If a seat opens up we will email your ticket straight away.</p>
@elseif ($forAttendee)
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">{{ $order->buyer_name }} has registered you for this event. Your ticket is below and attached.</p>
@elseif ($order->status === \App\Models\EventOrder::STATUS_PAID)
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Thank you. We have received your payment of <strong>K{{ number_format((float) $order->total, 2) }}</strong> ({{ $order->methodLabel() }}). Your official receipt is attached.</p>
@else
    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Your registration is confirmed.</p>
@endif

@include('emails.partials.event-details', ['event' => $event])

@unless ($waitlisted)
    <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;">Show the QR code on your phone at the entrance, or bring the attached printed ticket. Each code works once.</p>
    @foreach ($valid as $t)
        @php $png = $renderer->qrPngBytes($t, 240); @endphp
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:12px 0;border:1px dashed #cbd5e1;border-radius:10px;">
        <tr>
            <td style="padding:14px;width:150px;" valign="top">
                @if ($png)
                    <img src="{{ $message->embedData($png, 'ticket-'.$t->code.'.png', 'image/png') }}" alt="QR code {{ $t->code }}" width="140" height="140" style="display:block;">
                @else
                    <div style="width:140px;padding:30px 0;text-align:center;background:#1D2A68;color:#fff;font-family:monospace;font-size:18px;font-weight:bold;border-radius:8px;">{{ $t->code }}</div>
                @endif
            </td>
            <td style="padding:14px 14px 14px 0;" valign="top">
                <p style="margin:0;font-size:16px;font-weight:bold;">{{ $t->attendee_name }}</p>
                <p style="margin:4px 0 0 0;font-size:13px;color:#6b7280;">{{ $t->ticketType?->name ?? 'Ticket' }}</p>
                <p style="margin:10px 0 0 0;font-size:12px;color:#6b7280;">Ticket code</p>
                <p style="margin:0;font-family:monospace;font-size:18px;font-weight:bold;letter-spacing:2px;color:#1D2A68;">{{ $t->code }}</p>
            </td>
        </tr>
        </table>
    @endforeach
@endunless

@if ($isBuyer)
    <p style="margin:18px 0 0 0;font-size:14px;line-height:1.6;">Booking reference: <strong>{{ $order->reference }}</strong></p>
    <p style="margin:12px 0 0 0;">
        <a href="{{ $order->ticketsUrl() }}" style="display:inline-block;background:#1876c3;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 18px;border-radius:8px;">View or download your tickets</a>
    </p>
    <p style="margin:12px 0 0 0;font-size:12px;line-height:1.6;color:#6b7280;">Need a printed ticket? The LiVCCI office can print it for a small fee (K{{ number_format($event->effectivePrintFee(), 2) }} per ticket).</p>
@endif
@include('emails.partials.event-shell-bottom')
