@include('emails.partials.event-shell-top', ['heading' => 'See you tomorrow'])
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $name }},</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">A quick reminder that <strong>{{ $event->title }}</strong> is tomorrow.</p>
@include('emails.partials.event-details', ['event' => $event])
@if ($order)
    <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Have your QR code ready at the entrance.</p>
    <p style="margin:0;"><a href="{{ $order->ticketsUrl() }}" style="display:inline-block;background:#1876c3;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 18px;border-radius:8px;">Open your tickets</a></p>
@elseif ($event->partner_registration_url)
    <p style="margin:0;font-size:14px;line-height:1.6;">Not registered with {{ $event->partner_name ?: 'the organiser' }} yet? <a href="{{ $event->partner_registration_url }}" style="color:#1876c3;">Register here</a>.</p>
@endif
@include('emails.partials.event-shell-bottom')
