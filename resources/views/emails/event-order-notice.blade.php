@php
    $theme = match ($kind) {
        'pay_at_office' => 'warning',
        'refunded' => 'neutral',
        default => 'danger',
    };
    $badge = match ($kind) {
        'pay_at_office' => 'SEATS HELD',
        'refunded' => 'REFUNDED',
        default => 'CANCELLED',
    };
    $heading = match ($kind) {
        'pay_at_office' => 'Your seats are held',
        'refunded' => 'Refund recorded',
        default => 'Booking cancelled',
    };
@endphp
@extends('emails.layouts.base', ['theme' => $theme])

@section('title', $heading . ' — LivCCI Events')
@section('badge', $badge)
@section('heading', $heading)
@section('subheading', 'Hi ' . $order->buyer_name . ', here is an update on booking reference ' . $order->reference . '.')
@section('preheader', $heading . ' for ' . $event->title . ' (Ref: ' . $order->reference . ').')

@section('content')
    @if ($kind === 'pay_at_office')
        <p style="margin:0 0 14px 0;">We are holding <strong>{{ $order->tickets->count() }} seat(s)</strong> for you until <strong>{{ $order->expires_at?->timezone(\App\Models\ChamberEvent::TZ)->format('l, j F Y \a\t H:i') }}</strong>.</p>
        <div style="margin:0 0 18px 0;padding:14px 16px;background-color:#fffbeb;border-left:3px solid #B45309;border-radius:8px;font-size:14px;color:#78350f;">
            To confirm, pay <strong>K{{ number_format((float) $order->total, 2) }}</strong> in cash at the LivCCI office or bring a bank deposit slip, quoting reference <strong>{{ $order->reference }}</strong>. Your tickets and QR codes will be emailed once recorded.
        </div>
    @elseif ($kind === 'refunded')
        <p style="margin:0 0 14px 0;">Your booking <strong>{{ $order->reference }}</strong> has been cancelled and a refund of <strong>K{{ number_format((float) $order->total, 2) }}</strong> was recorded ({{ \App\Models\EventOrder::REFUND_METHODS[$order->refund_method] ?? $order->refund_method }}). Your tickets are no longer valid.</p>
        @if ($order->refund_note)
            <p style="margin:0 0 14px 0;font-size:14px;color:#475569;"><strong>Note:</strong> {{ $order->refund_note }}</p>
        @endif
    @else
        <p style="margin:0 0 14px 0;">Your booking <strong>{{ $order->reference }}</strong> has been cancelled and its tickets are no longer valid.</p>
    @endif

    @include('emails.partials.event-details', ['event' => $event])
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;">Questions about this booking?</p>
    <p style="margin:0;">Reply directly to this email with reference <strong>{{ $order->reference }}</strong> and our Secretariat will assist.</p>
@endsection
