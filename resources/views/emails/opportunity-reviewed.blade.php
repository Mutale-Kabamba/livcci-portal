<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>LivCCI</title></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:24px 0;"><tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 24px;"><h1 style="margin:0;color:#ffffff;font-size:22px;">
    {{ $approved ? 'Your opportunity is live' : 'Your opportunity was not approved' }}
</h1></td></tr>
<tr><td style="padding:24px;">
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $opportunity->submitter?->name ?? 'Member' }},</p>
@if ($approved)
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">The Secretariat has approved <strong>{{ $opportunity->title }}</strong> ({{ $opportunity->type_label }}). It is now listed on the LivCCI Opportunities page@if ($opportunity->deadline) until {{ $opportunity->deadline->format('j F Y') }}@endif.</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><a href="{{ route('opportunities.show', $opportunity->slug) }}" style="color:#1876C3;font-weight:bold;">View the listing</a></p>
@else
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">The Secretariat reviewed <strong>{{ $opportunity->title }}</strong> and could not approve it yet, for this reason:</p>
<div style="margin:0 0 12px 0;padding:12px 14px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;font-size:15px;line-height:1.6;white-space:pre-line;">{{ $opportunity->rejection_reason }}</div>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Sign in to the Member Portal, open <strong>My Opportunities</strong>, edit the post and save it to send it for review again.</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><a href="{{ url('/dashboard/my-opportunities') }}" style="color:#1876C3;font-weight:bold;">Open My Opportunities</a></p>
@endif
<p style="margin:20px 0 0 0;font-size:15px;line-height:1.6;">Regards,<br><strong>LivCCI Secretariat</strong></p>
<p style="margin:16px 0 0 0;font-size:12px;line-height:1.6;color:#6b7280;">Room 1, Old Civic Centre, Mosi-oa-Tunya Road | PO Box 4037, Livingstone | livcci@yahoo.com | +260 977 105068 / +260 977 885959</p>
</td></tr></table></td></tr></table>
</body>
</html>
