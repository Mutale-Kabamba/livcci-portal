<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Notice</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 24px;"><h1 style="margin:0;color:#ffffff;font-size:22px;">
    {{ $notice === 'terminated' ? 'Membership Terminated' : 'Notice of Subscription Default' }}
</h1></td></tr>
<tr><td style="padding:24px;">
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $profile->company_name }},</p>

@if ($notice === 'terminated')
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">
    Your subscription remained unpaid one month after our notice of default. Under clause 7.7.2 of the LivCCI Constitution your membership has therefore <strong>terminated</strong>, and your listing has been removed from the member directory.
</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">
    You may apply for reinstatement until <strong>{{ optional($profile->reinstatement_deadline)->format('d M Y') }}</strong> by paying all outstanding subscriptions@if ((float) \App\Models\Setting::get('membership.reinstatement_fee', 0) > 0) and the reinstatement fee@endif. After that date you will need to re-apply for membership.
</p>
@else
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">
    Our records show that your annual subscription has not been paid. Under clause 7.7.2 of the LivCCI Constitution your membership is <strong>suspended</strong>: until payment is made in full you cannot take part in meetings or other proceedings of the Chamber.
</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">
    Please settle the outstanding amount within <strong>one month</strong> of this notice. If it remains unpaid, your membership will terminate automatically.
</p>
@endif

<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><strong>Outstanding:</strong> ZMW {{ number_format($outstanding, 2) }}</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">
    You can pay online or upload proof of payment from the Member Portal. If you are facing difficulty, you may ask the Board for a payment plan of up to 12 months.
</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">If you have already paid, please disregard this notice and allow time for verification.</p>
<p style="margin:20px 0 0 0;font-size:15px;line-height:1.6;">Regards,<br><strong>LivCCI Secretariat</strong></p>
<p style="margin:16px 0 0 0;font-size:12px;line-height:1.6;color:#6b7280;">Room 1, Old Civic Centre, Mosi-oa-Tunya Road | PO Box 4037, Livingstone | livcci2019@gmail.com | +260 977 105068 / +260 977 885959</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
