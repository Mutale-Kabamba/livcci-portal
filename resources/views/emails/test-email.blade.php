@extends('emails.layouts.base', ['theme' => 'success'])

@section('title', 'LivCCI Portal — Test Email')
@section('badge', 'SMTP LIVE ✓')
@section('heading', 'Email delivery verified')
@section('subheading', 'Your LivCCI Member Portal is connected to Gmail SMTP and ready to send notifications.')
@section('preheader', 'Your LivCCI Portal email configuration is verified and live.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Mailer', 'value' => strtoupper($mailer), 'large' => true, 'color' => '#0F4C3A'],
            ['label' => 'SMTP Server', 'value' => $host . ':' . $port],
            ['label' => 'From Address', 'value' => $fromAddress],
            ['label' => 'Reply-To', 'value' => $replyToAddress],
            ['label' => 'Sent At', 'value' => $sentAt],
        ],
    ])

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#0F4C3A;">
                <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Open LivCCI Portal</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#0F4C3A;">Replies route straight to livcci2019@gmail.com.</p>
    <p style="margin:0;">Every notification type now uses its own tailored color theme, badge, and action card.</p>
@endsection
