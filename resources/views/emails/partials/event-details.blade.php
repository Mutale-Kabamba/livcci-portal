{{-- Event summary box: when, where, organiser, agenda highlights. --}}
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0;border:1px solid #e5e7eb;border-radius:10px;background:#f8fafc;">
<tr><td style="padding:16px 18px;">
    <p style="margin:0;font-size:17px;font-weight:bold;color:#1D2A68;">{{ $event->title }}</p>
    <p style="margin:8px 0 0 0;font-size:14px;line-height:1.6;"><strong>When:</strong> {{ $event->whenLabel() }}</p>
    @if ($event->venue)
        <p style="margin:4px 0 0 0;font-size:14px;line-height:1.6;"><strong>Where:</strong> {{ $event->venue }}
            @if ($event->venue_map_url) · <a href="{{ $event->venue_map_url }}" style="color:#1876c3;">Map</a>@endif
        </p>
    @endif
    <p style="margin:4px 0 0 0;font-size:14px;line-height:1.6;"><strong>Organiser:</strong> {{ $event->organiserName() }}</p>
    @if ($event->relationLoaded('sessions') ? $event->sessions->isNotEmpty() : $event->sessions()->exists())
        <p style="margin:12px 0 4px 0;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#6b7280;">Agenda</p>
        @foreach ($event->sessions->take(8) as $s)
            <p style="margin:2px 0;font-size:13px;line-height:1.5;">
                @if ($s->starts_at)<span style="color:#6b7280;">{{ $s->starts_at->timezone(\App\Models\ChamberEvent::TZ)->format('H:i') }}</span> · @endif
                {{ $s->title }}@if ($s->speaker) <span style="color:#6b7280;">({{ $s->speaker }})</span>@endif
            </p>
        @endforeach
    @endif
    <p style="margin:12px 0 0 0;"><a href="{{ $event->publicUrl() }}" style="color:#1876c3;font-size:13px;">Event page</a></p>
</td></tr>
</table>
