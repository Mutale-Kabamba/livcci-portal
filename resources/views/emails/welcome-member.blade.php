@extends('emails.layouts.base', ['theme' => 'brand'])

@section('title', 'Welcome to LivCCI')
@section('badge', 'WELCOME')
@section('heading', 'Complete your membership')
@section('subheading', 'Hi ' . $user->name . ', your LivCCI Member Portal account is ready. Complete these steps to activate your listing:')
@section('preheader', 'Welcome to LivCCI! Complete your profile, upload documents, and submit payment proof to activate your membership.')

@section('content')
    @if ($profile)
        @include('emails.partials.detail-rows', [
            'rows' => [
                ['label' => 'Business', 'value' => $profile->company_name, 'color' => '#1D2A68'],
                ['label' => 'Membership Tier', 'value' => $profile->membershipTier?->name ?? $profile->member_category],
                ['label' => 'Annual Fee', 'value' => $profile->membershipTier?->annual_fee !== null ? 'ZMW ' . number_format((float) $profile->membershipTier->annual_fee, 2) : null, 'large' => true, 'color' => '#1D2A68'],
            ],
        ])
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px 0;">
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 12px 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#1D2A68;color:#ffffff;font-size:12px;font-weight:700;">1</span>
            </td>
            <td valign="top" style="padding:4px 0 12px 8px;font-size:15px;color:#1e293b;">Review and complete your business profile</td>
        </tr>
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 12px 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#1D2A68;color:#ffffff;font-size:12px;font-weight:700;">2</span>
            </td>
            <td valign="top" style="padding:4px 0 12px 8px;font-size:15px;color:#1e293b;">Upload your required verification documents</td>
        </tr>
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 0 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#1D2A68;color:#ffffff;font-size:12px;font-weight:700;">3</span>
            </td>
            <td valign="top" style="padding:4px 0 0 8px;font-size:15px;color:#1e293b;">Upload your bank deposit proof of payment under <strong>My Payments</strong></td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#1D2A68;">
                <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Open Member Portal</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1D2A68;">Need help getting started?</p>
    <p style="margin:0;">Reply directly to this email or contact the LivCCI Secretariat and we will assist you.</p>
@endsection
