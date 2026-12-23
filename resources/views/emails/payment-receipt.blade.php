@extends('emails.layouts.base', ['theme' => 'success'])

@section('title', 'LivCCI Payment Receipt')
@section('badge', 'PAID ✓')
@section('heading', 'Payment confirmed')
@section('subheading', 'Thank you, ' . $profile->company_name . '. Your payment has been verified and recorded by the LivCCI Secretariat.')
@section('preheader', 'Your payment of ZMW ' . number_format((float) $amount, 2) . ' has been verified.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Amount Paid', 'value' => 'ZMW ' . number_format((float) $amount, 2), 'large' => true, 'color' => '#0F4C3A'],
            ['label' => 'Payment Method', 'value' => ucfirst(str_replace('_', ' ', (string) $paymentMethod))],
            ['label' => 'Reference', 'value' => $reference ?: 'N/A'],
            ['label' => 'Payment Date', 'value' => $paymentDate],
        ],
    ])

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#0F4C3A;">
                <a href="{{ url('/dashboard/my-payments') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">View Payment History</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#0F4C3A;">Keep this receipt for your records.</p>
    <p style="margin:0;">Your official receipt PDF is attached (where applicable) and always available in your Member Portal.</p>
@endsection
