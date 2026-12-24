@extends('emails.layouts.base', ['theme' => $isReminder ? 'warning' : 'brand'])

@section('title', 'Verify Your Email Address — LivCCI')
@section('badge', $isReminder ? 'REMINDER' : 'VERIFY EMAIL')
@section('heading', $isReminder ? 'Please verify your email' : 'Verify your email address')
@section('subheading', $isReminder
    ? 'Hi ' . ($user->name ?? 'Member') . ', the LivCCI Secretariat has sent a reminder to verify your email so your Member Portal and directory listing can be unlocked.'
    : 'Hi ' . ($user->name ?? 'Member') . ', thank you for applying to LivCCI. Verify your email address to unlock your Member Portal.')
@section('preheader', 'Confirm your email address to unlock your LivCCI Member Portal and directory listing.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Account Email', 'value' => $user->email ?? '', 'color' => $isReminder ? '#B45309' : '#1D2A68'],
        ],
    ])

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 10px 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:{{ $isReminder ? '#B45309' : '#1D2A68' }};color:#ffffff;font-size:12px;font-weight:700;">1</span>
            </td>
            <td valign="top" style="padding:4px 0 10px 8px;font-size:14px;color:#1e293b;text-align:left;">Click the verification button below to confirm your email</td>
        </tr>
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 0 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:{{ $isReminder ? '#B45309' : '#1D2A68' }};color:#ffffff;font-size:12px;font-weight:700;">2</span>
            </td>
            <td valign="top" style="padding:4px 0 0 8px;font-size:14px;color:#1e293b;text-align:left;">Unlock all Member Portal features and activate your directory listing</td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:{{ $isReminder ? '#B45309' : '#1D2A68' }};">
                <a href="{{ $verificationUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Verify Email Address</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:{{ $isReminder ? '#78350F' : '#1D2A68' }};">This verification link expires in 60 minutes.</p>
    <p style="margin:0;">If the link has expired, sign in to your Member Portal and click <strong>Resend Verification Email</strong>.</p>
@endsection
