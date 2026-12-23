@extends('emails.layouts.base', ['theme' => 'event'])

@section('title', 'Reminder: ' . $event->title . ' — LivCCI Events')
@section('badge', 'TOMORROW')
@section('heading', 'See you tomorrow')
@section('subheading', 'Hi ' . $name . ', a quick reminder that ' . $event->title . ' is happening tomorrow.')
@section('preheader', 'Reminder: ' . $event->title . ' is tomorrow.')

@section('content')
    @include('emails.partials.event-details', ['event' => $event])

    @if ($order)
        <p style="margin:0 0 18px 0;font-size:14px;color:#475569;">Please have your QR code ready on your phone or printed at the entrance for quick check-in.</p>
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
            <tr>
                <td style="border-radius:999px;background-color:#1876C3;">
                    <a href="{{ $order->ticketsUrl() }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Open Your Tickets</a>
                </td>
            </tr>
        </table>
    @elseif ($event->partner_registration_url)
        <p style="margin:0 0 16px 0;font-size:14px;color:#475569;">Not registered with {{ $event->partner_name ?: 'the organiser' }} yet?</p>
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
            <tr>
                <td style="border-radius:999px;background-color:#1876C3;">
                    <a href="{{ $event->partner_registration_url }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Complete Registration</a>
                </td>
            </tr>
        </table>
    @endif
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1E3A8A;">We look forward to welcoming you.</p>
    <p style="margin:0;">Need directions or assistance? Reply to this email to reach the LivCCI Events desk.</p>
@endsection
