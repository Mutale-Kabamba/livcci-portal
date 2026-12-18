<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>LivCCI</title></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:24px 0;"><tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 24px;"><h1 style="margin:0;color:#ffffff;font-size:22px;">Payment not approved</h1></td></tr>
<tr><td style="padding:24px;">
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Dear {{ $profile->company_name }},</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">We could not approve the payment you submitted:</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><strong>Amount:</strong> ZMW {{ number_format((float) $payment->amount, 2) }}<br>
<strong>Method:</strong> {{ $payment->payment_method }}<br>
<strong>Reference:</strong> {{ $payment->reference ?: '—' }}<br>
<strong>Date:</strong> {{ optional($payment->payment_date)->format('d M Y') }}</p>
<div style="margin:0 0 12px 0;padding:12px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:15px;line-height:1.6;white-space:pre-line;"><strong>Reason:</strong> {{ $payment->rejection_reason }}</div>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;">Please upload a clear proof of payment again from <strong>My Payments</strong> in the Member Portal, or pay online.</p>
<p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;"><a href="{{ url('/dashboard/my-payments') }}" style="color:#1876C3;font-weight:bold;">Go to My Payments</a></p>
<p style="margin:20px 0 0 0;font-size:15px;line-height:1.6;">Regards,<br><strong>LivCCI Secretariat</strong></p>
<p style="margin:16px 0 0 0;font-size:12px;line-height:1.6;color:#6b7280;">Room 1, Old Civic Centre, Mosi-oa-Tunya Road | PO Box 4037, Livingstone | livcci2019@gmail.com | +260 977 105068 / +260 977 885959</p>
</td></tr></table></td></tr></table>
</body>
</html>
