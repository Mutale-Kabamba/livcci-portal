@php
    $isApproved = $kind === \App\Mail\BusinessVerificationMail::APPROVED;
@endphp
@extends('emails.layouts.base', ['theme' => $isApproved ? 'success' : 'danger'])

@section('title', $isApproved ? 'Business Details Approved' : 'Business Details Need Attention')
@section('badge', $isApproved ? 'VERIFIED ✓' : 'ACTION NEEDED')
@section('heading', $isApproved ? 'Business details approved' : 'Updates needed on your profile')
@section('subheading', $isApproved
    ? 'The LivCCI Secretariat has verified the business details and documents for ' . $profile->company_name . '.'
    : 'We reviewed ' . $profile->company_name . ' and need a few updates before we can approve your profile.')
@section('preheader', $isApproved ? 'Your LivCCI business details have been approved.' : 'Please review the Secretariat feedback on your LivCCI business profile.')

@section('content')
    @if ($isApproved)
        @if (empty($blockers))
            <p style="margin:0 0 22px 0;font-size:15px;color:#1e293b;">Everything is verified and your business is now <strong>live in the public LivCCI Member Directory</strong>.</p>
        @else
            <p style="margin:0 0 14px 0;font-size:14px;font-weight:700;color:#0F4C3A;">Before your business appears in the public directory:</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
                @foreach ($blockers as $idx => $blocker)
                    <tr>
                        <td valign="top" style="width:32px;padding:4px 0 10px 0;">
                            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#0F4C3A;color:#ffffff;font-size:12px;font-weight:700;">{{ $idx + 1 }}</span>
                        </td>
                        <td valign="top" style="padding:4px 0 10px 8px;font-size:14px;color:#1e293b;">{{ $blocker }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
            <tr>
                <td style="border-radius:999px;background-color:#0F4C3A;">
                    <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Open Member Portal</a>
                </td>
            </tr>
        </table>
    @else
        @if (!empty($issues))
            <p style="margin:0 0 12px 0;font-size:14px;font-weight:700;color:#881337;">Please address the following items:</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 16px 0;">
                @foreach ($issues as $idx => $issue)
                    <tr>
                        <td valign="top" style="width:32px;padding:4px 0 10px 0;">
                            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:999px;background-color:#B91C1C;color:#ffffff;font-size:12px;font-weight:700;">{{ $idx + 1 }}</span>
                        </td>
                        <td valign="top" style="padding:4px 0 10px 8px;font-size:14px;color:#1e293b;">{{ $issue }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if (filled($profile->verification_notes))
            <div style="margin:0 0 22px 0;padding:14px 16px;background-color:#fef2f2;border-left:3px solid #B91C1C;border-radius:8px;font-size:14px;color:#7f1d1d;">
                <strong>Reviewer Note:</strong> {{ $profile->verification_notes }}
            </div>
        @endif

        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
            <tr>
                <td style="border-radius:999px;background-color:#B91C1C;">
                    <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Update Business Profile</a>
                </td>
            </tr>
        </table>
    @endif
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:{{ $isApproved ? '#0F4C3A' : '#881337' }};">{{ $isApproved ? 'Thank you for keeping your records up to date.' : 'Once updated, our Secretariat will re-review promptly.' }}</p>
    <p style="margin:0;">Have a question? Reply directly to this email to reach the LivCCI Secretariat.</p>
@endsection
