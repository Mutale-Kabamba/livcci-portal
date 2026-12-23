@extends('emails.layouts.base', ['theme' => 'brand'])

@section('title', 'LivCCI Invoice Issued')
@section('badge', 'INVOICE')
@section('heading', 'Your membership invoice is ready')
@section('subheading', 'A new invoice has been issued for ' . $profile->company_name . '. Settle via bank deposit and upload your proof of payment.')
@section('preheader', 'Invoice ' . $invoice->invoice_number . ' for ZMW ' . number_format((float) $invoice->amount, 2) . ' has been issued.')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'Amount Due', 'value' => 'ZMW ' . number_format((float) $invoice->amount, 2), 'large' => true, 'color' => '#1D2A68'],
            ['label' => 'Invoice Number', 'value' => $invoice->invoice_number],
            ['label' => 'Due Date', 'value' => optional($invoice->due_date)->format('d M Y') ?? 'N/A'],
            ['label' => 'Status', 'value' => ucfirst(str_replace('_', ' ', (string) $invoice->status))],
        ],
    ])

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#1D2A68;">
                <a href="{{ url('/dashboard/my-payments') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">Upload Proof of Payment</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1D2A68;">Payment via Bank Deposit</p>
    <p style="margin:0;">View LivCCI bank account details and upload your deposit slip under <strong>My Payments</strong> in the Member Portal.</p>
@endsection
