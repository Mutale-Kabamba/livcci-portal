@extends('emails.layouts.base', ['theme' => 'warning'])

@section('title', 'LivCCI Membership Renewal Reminder')
@section('badge', 'RENEWAL')
@section('heading', 'Time to renew your membership')
@section('subheading', $profile->company_name . ', your annual LivCCI membership is due for renewal in ' . $daysRemaining . ' ' . \Illuminate\Support\Str::plural('day', $daysRemaining) . '.')
@section('preheader', 'Friendly reminder to renew your LivCCI membership before it expires.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Days Remaining', 'value' => $daysRemaining . ' ' . \Illuminate\Support\Str::plural('day', $daysRemaining), 'large' => true, 'color' => '#B45309'],
            ['label' => 'Business', 'value' => $profile->company_name],
            ['label' => 'Membership Tier', 'value' => $profile->membershipTier?->name ?? $profile->member_category, 'color' => '#78350F'],
        ],
    ])

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 10px 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#B45309;color:#ffffff;font-size:12px;font-weight:700;">1</span>
            </td>
            <td valign="top" style="padding:4px 0 10px 8px;font-size:14px;color:#1e293b;">Deposit your annual subscription into the LivCCI bank account</td>
        </tr>
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 0 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#B45309;color:#ffffff;font-size:12px;font-weight:700;">2</span>
            </td>
            <td valign="top" style="padding:4px 0 0 8px;font-size:14px;color:#1e293b;">Upload your deposit slip under <strong>My Payments</strong></td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#B45309;">
                <a href="{{ url('/dashboard/my-payments') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Renew in Member Portal</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#78350F;">Already paid?</p>
    <p style="margin:0;">Please disregard this reminder while the LivCCI Secretariat verifies your receipt.</p>
@endsection
