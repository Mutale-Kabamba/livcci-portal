<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>LivCCI</title></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:24px 0;"><tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
<tr><td style="background:#1D2A68;padding:20px 24px;"><h1 style="margin:0;color:#ffffff;font-size:22px;">New website inquiry</h1></td></tr>
<tr><td style="padding:24px;">
<table role="presentation" cellspacing="0" cellpadding="0" style="font-size:15px;line-height:1.6;margin:0 0 16px 0;">
<tr><td style="padding:2px 16px 2px 0;color:#6b7280;">From</td><td><strong>{{ $inquiry->name }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0;color:#6b7280;">Email</td><td><a href="mailto:{{ $inquiry->email }}" style="color:#1876C3;">{{ $inquiry->email }}</a></td></tr>
@if ($inquiry->phone)
<tr><td style="padding:2px 16px 2px 0;color:#6b7280;">Phone</td><td>{{ $inquiry->phone }}</td></tr>
@endif
<tr><td style="padding:2px 16px 2px 0;color:#6b7280;">Topic</td><td>{{ $inquiry->subject_label }}</td></tr>
</table>
<div style="padding:14px 16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;font-size:15px;line-height:1.6;white-space:pre-line;">{{ $inquiry->message }}</div>
<p style="margin:16px 0 0 0;font-size:14px;line-height:1.6;">Reply to this email to answer {{ $inquiry->name }} directly. The message is also saved in the admin panel under <strong>Contact messages</strong>.</p>
</td></tr></table></td></tr></table>
</body>
</html>
