<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Asset insurance</title></head>
<body style="margin:0;padding:24px 0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
<table role="presentation" width="640" align="center" cellspacing="0" cellpadding="0" style="max-width:640px;width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 26px;border-bottom:4px solid #F4B223;">
    <p style="margin:0 0 4px 0;color:#F4B223;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">LiVCCI Finance</p>
    <h1 style="margin:0;color:#ffffff;font-size:20px;">Asset insurance to renew</h1>
</td></tr>
<tr><td style="padding:22px 26px;">
    <p style="margin:0 0 14px 0;font-size:15px;line-height:1.6;">The insurance on these assets has lapsed or lapses within 30 days:</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;border-collapse:collapse;">
        <tr style="background:#f3f4f6;"><th align="left" style="padding:6px 8px;">Asset</th><th align="left" style="padding:6px 8px;">Insurer / policy</th><th align="left" style="padding:6px 8px;">Cover ends</th></tr>
        @foreach ($assets as $asset)
            <tr>
                <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;">{{ $asset->tag }} · {{ $asset->name }}</td>
                <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;">{{ $asset->insurer ?: '-' }}{{ $asset->policy_number ? ' · ' . $asset->policy_number : '' }}</td>
                <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;color:{{ $asset->insurance_expires_on->isPast() ? '#b91c1c' : '#111827' }};">
                    {{ $asset->insurance_expires_on->format('d M Y') }}{{ $asset->insurance_expires_on->isPast() ? ' (lapsed)' : '' }}
                </td>
            </tr>
        @endforeach
    </table>
    <p style="margin:18px 0 0 0;"><a href="{{ $url }}" style="display:inline-block;background:#1876c3;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 18px;border-radius:8px;">Open the asset register</a></p>
    <p style="margin:14px 0 0 0;font-size:12px;color:#6b7280;">Once renewed, update the cover end date on each asset to stop these reminders.</p>
</td></tr>
</table>
</body>
</html>
