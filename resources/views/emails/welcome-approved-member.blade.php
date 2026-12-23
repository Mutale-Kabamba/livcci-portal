@extends('emails.layouts.base', ['theme' => 'success'])

@section('title', 'Welcome to LivCCI — Membership Approved')
@section('badge', 'APPROVED ✓')
@section('heading', 'Your membership is approved')
@section('subheading', 'Congratulations ' . ($profile->user?->name ?? $profile->company_name) . '! ' . $profile->company_name . ' is now an official member of LivCCI.')
@section('preheader', 'Congratulations! Your LivCCI membership has been approved.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Business', 'value' => $profile->company_name, 'large' => true, 'color' => '#0F4C3A'],
            ['label' => 'Membership Tier', 'value' => $profile->membershipTier?->name ?? $profile->member_category],
            ['label' => 'Member Number', 'value' => $profile->member_number, 'color' => '#0F4C3A'],
        ],
    ])

    <p style="margin:0 0 22px 0;font-size:14px;color:#475569;">From your dashboard you can download your membership certificate, manage your public directory listing, register for events, and access member opportunities.</p>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#0F4C3A;">
                <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Go to Member Dashboard</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#0F4C3A;">Welcome to the Livingstone business community.</p>
    <p style="margin:0;">We look forward to supporting your organisation through Chamber advocacy, networking, and visibility.</p>
@endsection
