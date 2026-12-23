@extends('emails.layouts.base', ['theme' => 'success'])

@section('title', 'Directory Eligibility Confirmed')
@section('badge', 'DIRECTORY ✓')
@section('heading', 'Eligible for the Member Directory')
@section('subheading', $profile->company_name . ' has reached ' . number_format($percentage, 1) . '% of the annual membership fee and qualifies for public listing.')
@section('preheader', 'Your business is now eligible for the LivCCI Public Member Directory.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Amount Paid', 'value' => 'ZMW ' . number_format($amountPaid, 2), 'large' => true, 'color' => '#0F4C3A'],
            ['label' => 'Annual Fee', 'value' => 'ZMW ' . number_format($annualFee, 2)],
            ['label' => 'Payment Progress', 'value' => number_format($percentage, 1) . '%', 'color' => '#0F4C3A'],
        ],
    ])

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#0F4C3A;">
                <a href="{{ url('/dashboard') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">View Member Dashboard</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#0F4C3A;">Increase your visibility across Livingstone.</p>
    <p style="margin:0;">Make sure your business description, logo, and contact details are up to date in the portal.</p>
@endsection
