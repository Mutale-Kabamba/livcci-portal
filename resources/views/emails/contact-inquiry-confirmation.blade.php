@extends('emails.layouts.base', ['theme' => 'brand'])

@section('title', 'We Received Your Message — LivCCI')
@section('badge', 'RECEIVED ✓')
@section('heading', 'We received your message')
@section('subheading', 'Thank you, ' . $inquiry->name . '. The LivCCI Secretariat has received your inquiry and will reply within two working days.')
@section('preheader', 'Thank you for contacting LivCCI. We have received your message.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Topic', 'value' => $inquiry->subject_label, 'large' => true, 'color' => '#1D2A68'],
            ['label' => 'Submitted By', 'value' => $inquiry->name],
            ['label' => 'Your Email', 'value' => $inquiry->email],
        ],
    ])

    <div style="margin:0 0 22px 0;padding:14px 16px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:14px;line-height:1.65;color:#334155;white-space:pre-line;text-align:center;">{{ $inquiry->message }}</div>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#1D2A68;">
                <a href="{{ url('/') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Visit LivCCI Portal</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1D2A68;">Need an urgent response?</p>
    <p style="margin:0;">Call the LivCCI Secretariat directly on +260 977 105068 | +260 977 885959.</p>
@endsection
