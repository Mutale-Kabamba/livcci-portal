<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>LivCCI</title></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:24px 0;"><tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 24px;"><h1 style="margin:0;color:#ffffff;font-size:22px;">
    {{ $kind === 'approved' ? 'Business details approved' : 'Action needed on your application' }}
</h1></td></tr>
<tr><td style="padding:24px;">
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $profile->company_name }},</p>
@if ($kind === 'approved')
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">The Secretariat has reviewed your business details and documents, and everything is in order.</p>
@if (count($blockers))
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Your business will appear in the LivCCI member directory once the following is complete:</p>
<ul style="margin:0 0 12px 18px;padding:0;font-size:15px;line-height:1.6;">@foreach ($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>
@else
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Your payment is also approved, so your business is now listed in the member directory.</p>
@endif
@else
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Thank you for registering. Before we can approve your business, please update the following:</p>
@if (count($issues))
<ul style="margin:0 0 12px 18px;padding:0;font-size:15px;line-height:1.6;">@foreach ($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>
@endif
<div style="margin:0 0 12px 0;padding:12px 14px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;font-size:15px;line-height:1.6;white-space:pre-line;">{{ $profile->verification_feedback }}</div>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Sign in to the Member Portal, open <strong>My Businesses</strong>, make the changes, and press <strong>Resubmit for review</strong>.</p>
@endif
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><a href="{{ url('/dashboard/my-businesses') }}" style="color:#1876C3;font-weight:bold;">Open the Member Portal</a></p>
<p style="margin:20px 0 0 0;font-size:15px;line-height:1.6;">Regards,<br><strong>LivCCI Secretariat</strong></p>
<p style="margin:16px 0 0 0;font-size:12px;line-height:1.6;color:#6b7280;">Room 1, Old Civic Centre, Mosi-oa-Tunya Road | PO Box 4037, Livingstone | livcci2019@gmail.com | +260 977 105068 / +260 977 885959</p>
</td></tr></table></td></tr></table>
</body>
</html>
