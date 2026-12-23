@php
    $isTerminated = $notice === 'terminated';
@endphp
@extends('emails.layouts.base', ['theme' => $isTerminated ? 'danger' : 'warning'])

@section('title', $isTerminated ? 'Membership Terminated' : 'Notice of Subscription Default')
@section('badge', $isTerminated ? 'TERMINATED' : 'SUSPENDED')
@section('heading', $isTerminated ? 'Membership terminated' : 'Notice of subscription default')
@section('subheading', $isTerminated
    ? $profile->company_name . ', your membership has terminated due to an unpaid annual subscription and your directory listing has been removed.'
    : $profile->company_name . ', your annual subscription is overdue and your membership is currently suspended.')
@section('preheader', $isTerminated ? 'Your LivCCI membership has terminated.' : 'Your LivCCI membership is suspended pending settlement of your annual subscription.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Outstanding Balance', 'value' => 'ZMW ' . number_format($outstanding, 2), 'large' => true, 'color' => $isTerminated ? '#B91C1C' : '#B45309'],
            $isTerminated
                ? ['label' => 'Reinstatement Until', 'value' => optional($profile->reinstatement_deadline)->format('d M Y')]
                : ['label' => 'Settlement Window', 'value' => 'Within 1 month of this notice'],
        ],
    ])

    @if ($isTerminated)
        <p style="margin:0 0 20px 0;font-size:14px;color:#475569;">You may apply for reinstatement until <strong>{{ optional($profile->reinstatement_deadline)->format('d M Y') }}</strong> by settling all outstanding subscriptions@if ((float) \App\Models\Setting::get('membership.reinstatement_fee', 0) > 0) and the applicable reinstatement fee@endif. After that date, a new membership application will be required.</p>
    @else
        <p style="margin:0 0 20px 0;font-size:14px;color:#475569;">Until payment is made in full, you cannot participate in meetings or other Chamber proceedings. If the balance remains unpaid after one month, membership will terminate automatically.</p>
    @endif

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:{{ $isTerminated ? '#B91C1C' : '#B45309' }};">
                <a href="{{ url('/dashboard/my-payments') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Upload Proof of Payment</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:{{ $isTerminated ? '#881337' : '#78350F' }};">Need a payment plan or already paid?</p>
    <p style="margin:0;">Reply to request a Board-approved payment plan (up to 12 months), or disregard this notice if your payment is already being verified.</p>
@endsection
