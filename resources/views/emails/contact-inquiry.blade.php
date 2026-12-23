@extends('emails.layouts.base', ['theme' => 'neutral'])

@section('title', 'New Website Inquiry — LivCCI')
@section('badge', 'INQUIRY')
@section('heading', 'New website inquiry')
@section('subheading', $inquiry->subject_label . ' from ' . $inquiry->name)
@section('preheader', 'New contact message from ' . $inquiry->name . ' (' . $inquiry->subject_label . ').')

@section('content')
    @include('emails.partials.detail-rows', [
        'rows' => [
            ['label' => 'From', 'value' => $inquiry->name, 'large' => true, 'color' => '#1D2A68'],
            ['label' => 'Email', 'value' => $inquiry->email, 'href' => 'mailto:' . $inquiry->email, 'color' => '#1876C3'],
            ['label' => 'Phone', 'value' => $inquiry->phone],
            ['label' => 'Topic', 'value' => $inquiry->subject_label, 'color' => '#1D2A68'],
        ],
    ])

    <div style="padding:16px 18px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:15px;line-height:1.65;color:#1e293b;white-space:pre-line;text-align:center;">{{ $inquiry->message }}</div>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1D2A68;">Reply directly to answer {{ $inquiry->name }}.</p>
    <p style="margin:0;">A copy of this inquiry is also saved in the admin panel under <strong>Contact Messages</strong>.</p>
@endsection
