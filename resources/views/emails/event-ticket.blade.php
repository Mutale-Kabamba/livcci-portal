@php
    $valid = $tickets->where('status', \App\Models\EventTicket::STATUS_VALID);
    $waitlisted = $valid->isEmpty();
    $heading = $promoted
        ? 'A seat has opened up for you'
        : ($waitlisted
            ? 'You are on the waitlist'
            : ($valid->count() > 1 ? 'Your tickets are ready' : 'Your ticket is ready'));
    $greet = $forAttendee || $promoted ? ($tickets->first()?->attendee_name ?? $order->buyer_name) : $order->buyer_name;
@endphp
@extends('emails.layouts.base', ['theme' => $waitlisted ? 'warning' : 'event'])

@section('title', $heading . ' — ' . $event->title)
@section('badge', $waitlisted ? 'WAITLIST' : 'EVENT TICKET')
@section('heading', $heading)
@section('subheading', 'Hi ' . $greet . ', here are your registration details for ' . $event->title . '.')
@section('preheader', $heading . ' for ' . $event->title . '.')

@section('content')
    @if ($promoted)
        <p style="margin:0 0 14px 0;">Good news: a seat became available and it is now yours. Your ticket is below and attached.</p>
    @elseif ($waitlisted)
        <p style="margin:0 0 14px 0;">This event is currently fully booked, so you have been placed on the waitlist. If a seat opens up, we will email your ticket straight away.</p>
    @elseif ($forAttendee)
        <p style="margin:0 0 14px 0;">{{ $order->buyer_name }} has registered you for this event. Your ticket is below and attached.</p>
    @elseif ($order->status === \App\Models\EventOrder::STATUS_PAID)
        <p style="margin:0 0 14px 0;">Thank you. We have received your payment of <strong>K{{ number_format((float) $order->total, 2) }}</strong> ({{ $order->methodLabel() }}). Your official receipt is attached.</p>
    @else
        <p style="margin:0 0 14px 0;">Your registration is confirmed.</p>
    @endif

    @include('emails.partials.event-details', ['event' => $event])

    @unless ($waitlisted)
        <p style="margin:0 0 10px 0;font-size:14px;color:#475569;">Show the QR code on your phone at the entrance, or bring the attached printed ticket. Each code works once.</p>
        @foreach ($valid as $t)
            @php $png = $renderer->qrPngBytes($t, 240); @endphp
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:12px 0;border:1px dashed #cbd5e1;border-radius:12px;background-color:#f8fafc;">
                <tr>
                    <td style="padding:14px;width:144px;" valign="top">
                        @if ($png)
                            <img src="{{ $message->embedData($png, 'ticket-'.$t->code.'.png', 'image/png') }}" alt="QR code {{ $t->code }}" width="132" height="132" style="display:block;border-radius:6px;">
                        @else
                            <div style="width:132px;padding:28px 0;text-align:center;background:#1D2A68;color:#ffffff;font-family:monospace;font-size:17px;font-weight:bold;border-radius:8px;">{{ $t->code }}</div>
                        @endif
                    </td>
                    <td style="padding:14px 14px 14px 0;" valign="top">
                        <p style="margin:0;font-size:16px;font-weight:700;color:#111827;">{{ $t->attendee_name }}</p>
                        <p style="margin:3px 0 0 0;font-size:13px;color:#64748b;">{{ $t->ticketType?->name ?? 'Ticket' }}</p>
                        <p style="margin:10px 0 0 0;font-size:11px;text-transform:uppercase;letter-spacing:0.6px;color:#64748b;">Ticket Code</p>
                        <p style="margin:2px 0 0 0;font-family:monospace;font-size:18px;font-weight:700;letter-spacing:2px;color:#1D2A68;">{{ $t->code }}</p>
                    </td>
                </tr>
            </table>
        @endforeach
    @endunless

    @if ($isBuyer)
        <p style="margin:18px 0 14px 0;font-size:14px;color:#475569;">Booking reference: <strong style="color:#111827;">{{ $order->reference }}</strong></p>
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
            <tr>
                <td style="border-radius:999px;background-color:#1876C3;">
                    <a href="{{ $order->ticketsUrl() }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">View or Download Tickets</a>
                </td>
            </tr>
        </table>
    @endif
@endsection

@if ($isBuyer)
    @section('after_card')
        <p style="margin:0 0 4px 0;font-weight:700;color:#1E3A8A;">Need a printed ticket?</p>
        <p style="margin:0;">The LivCCI office can print your ticket for K{{ number_format($event->effectivePrintFee(), 2) }} per ticket.</p>
    @endsection
@endif
