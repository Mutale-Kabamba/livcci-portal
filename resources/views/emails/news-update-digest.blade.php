@extends('emails.layouts.base', ['theme' => 'event'])

@section('title', 'LivCCI Updates — News & Events Digest')
@section('badge', 'UPDATES')
@section('heading', 'Latest from LivCCI')
@section('subheading', 'Recent announcements, news, and upcoming events from the Livingstone Chamber of Commerce & Industry.')
@section('preheader', 'Latest announcements, news, and upcoming events from LivCCI.')

@section('content')
    @foreach($events as $event)
        <div style="margin:0 0 16px 0;padding:14px 16px;background-color:#f8fafc;border-left:3px solid #1876C3;border-radius:10px;">
            <p style="margin:0 0 4px 0;font-size:15px;font-weight:700;color:#1D2A68;">{{ $event['title'] ?? 'Update' }}</p>
            <p style="margin:0 0 6px 0;font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">
                {{ $event['type'] ?? 'News' }}@if(!empty($event['event_date'])) &middot; {{ \Illuminate\Support\Carbon::parse($event['event_date'])->format('d M Y') }}@endif
            </p>
            <p style="margin:0;font-size:14px;line-height:1.6;color:#334155;">{{ $event['description'] ?? '' }}</p>
        </div>
    @endforeach

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:8px auto 0 auto;">
        <tr>
            <td style="border-radius:999px;background-color:#1876C3;">
                <a href="{{ url('/events') }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:999px;">View All News &amp; Events</a>
            </td>
        </tr>
    </table>
@endsection

@section('after_card')
    <p style="margin:0 0 4px 0;font-weight:700;color:#1E3A8A;">Stay connected with Livingstone business.</p>
    <p style="margin:0;">Log in to your Member Portal anytime to browse upcoming sessions and opportunities.</p>
@endsection
