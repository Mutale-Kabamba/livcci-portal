@extends('emails.layouts.base', ['theme' => 'warning'])

@section('title', 'Asset Insurance Renewal Alert — LivCCI')
@section('badge', 'INSURANCE')
@section('heading', 'Asset insurance to renew')
@section('subheading', 'The insurance cover on these Chamber assets has lapsed or expires within 30 days.')
@section('preheader', 'One or more LivCCI assets require insurance renewal.')

@section('content')
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;font-size:13px;border-collapse:collapse;">
        <thead>
            <tr style="background-color:#f8fafc;">
                <th align="left" style="padding:9px 10px;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:700;">Asset</th>
                <th align="left" style="padding:9px 10px;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:700;">Insurer / Policy</th>
                <th align="left" style="padding:9px 10px;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:700;">Cover Ends</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($assets as $asset)
                <tr>
                    <td style="padding:9px 10px;border-bottom:1px solid #eef2f6;color:#111827;font-weight:600;">{{ $asset->tag }} &middot; {{ $asset->name }}</td>
                    <td style="padding:9px 10px;border-bottom:1px solid #eef2f6;color:#475569;">{{ $asset->insurer ?: '-' }}{{ $asset->policy_number ? ' · ' . $asset->policy_number : '' }}</td>
                    <td style="padding:9px 10px;border-bottom:1px solid #eef2f6;font-weight:700;color:{{ $asset->insurance_expires_on->isPast() ? '#B91C1C' : '#111827' }};">
                        {{ $asset->insurance_expires_on->format('d M Y') }}{{ $asset->insurance_expires_on->isPast() ? ' (lapsed)' : '' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#B45309;">
                <a href="{{ $url }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Open Asset Register</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#78350F;">Internal LivCCI Finance Reminder</p>
    <p style="margin:0;">Once renewed, update the cover end date on each asset to stop these reminders.</p>
@endsection
