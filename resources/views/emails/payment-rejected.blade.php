@extends('emails.layouts.base', ['theme' => 'danger'])

@section('title', 'Payment Needs Attention')
@section('badge', 'RE-UPLOAD')
@section('heading', 'Payment proof not approved')
@section('subheading', 'We reviewed the proof of payment of ZMW ' . number_format((float) $payment->amount, 2) . ' for ' . $profile->company_name . ' and could not approve it yet.')
@section('preheader', 'Your submitted proof of payment needs attention. Please re-upload a clear bank deposit slip.')

@section('content')
    @if (filled($payment->rejection_reason))
        <div style="margin:0 0 20px 0;padding:14px 16px;background-color:#fef2f2;border-left:3px solid #B91C1C;border-radius:8px;font-size:14px;color:#7f1d1d;">
            <strong>Reason:</strong> {{ $payment->rejection_reason }}
        </div>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 10px 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#B91C1C;color:#ffffff;font-size:12px;font-weight:700;">1</span>
            </td>
            <td valign="top" style="padding:4px 0 10px 8px;font-size:14px;color:#1e293b;">Open <strong>My Payments</strong> in the Member Portal</td>
        </tr>
        <tr>
            <td valign="top" style="width:32px;padding:4px 0 0 0;">
                <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#B91C1C;color:#ffffff;font-size:12px;font-weight:700;">2</span>
            </td>
            <td valign="top" style="padding:4px 0 0 8px;font-size:14px;color:#1e293b;">Upload a clear bank deposit slip or updated proof of payment</td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#B91C1C;">
                <a href="{{ url('/dashboard/my-payments') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Upload Updated Proof</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#881337;">Think this was a mistake?</p>
    <p style="margin:0;">Reply directly to this email with your deposit reference and our Secretariat will assist.</p>
@endsection
