{{-- Event summary box: centered stacked headings on top of bold details. --}}
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:16px 0 20px 0;border:1px solid #e2e8f0;border-radius:12px;background-color:#f8fafc;">
    <tr>
        <td align="center" style="padding:18px 20px;text-align:center;">
            <p style="margin:0 0 12px 0;font-size:17px;font-weight:800;color:#1D2A68;">{{ $event->title }}</p>

            <p style="margin:0 0 2px 0;font-size:11px;font-weight:700;letter-spacing:0.9px;text-transform:uppercase;color:#64748b;">When</p>
            <p style="margin:0 0 10px 0;font-size:14px;font-weight:700;color:#111827;">{{ $event->whenLabel() }}</p>

            @if ($event->venue)
                <p style="margin:0 0 2px 0;font-size:11px;font-weight:700;letter-spacing:0.9px;text-transform:uppercase;color:#64748b;">Where</p>
                <p style="margin:0 0 10px 0;font-size:14px;font-weight:700;color:#111827;">
                    {{ $event->venue }}
                    @if ($event->venue_map_url)
                        &middot; <a href="{{ $event->venue_map_url }}" style="color:#1876C3;text-decoration:underline;">Map</a>
                    @endif
                </p>
            @endif

            <p style="margin:0 0 2px 0;font-size:11px;font-weight:700;letter-spacing:0.9px;text-transform:uppercase;color:#64748b;">Organiser</p>
            <p style="margin:0;font-size:14px;font-weight:700;color:#111827;">{{ $event->organiserName() }}</p>

            @if ($event->relationLoaded('sessions') ? $event->sessions->isNotEmpty() : $event->sessions()->exists())
                <p style="margin:14px 0 6px 0;font-size:11px;font-weight:700;letter-spacing:0.9px;text-transform:uppercase;color:#64748b;">Agenda</p>
                @foreach ($event->sessions->take(8) as $s)
                    <p style="margin:2px 0;font-size:13px;line-height:1.5;color:#1e293b;">
                        @if ($s->starts_at)<strong style="color:#1D2A68;">{{ $s->starts_at->timezone(\App\Models\ChamberEvent::TZ)->format('H:i') }}</strong> &middot; @endif
                        {{ $s->title }}@if ($s->speaker) <span style="color:#64748b;">({{ $s->speaker }})</span>@endif
                    </p>
                @endforeach
            @endif

            <p style="margin:14px 0 0 0;"><a href="{{ $event->publicUrl() }}" style="color:#1876C3;font-size:13px;font-weight:700;text-decoration:underline;">View Event Page</a></p>
        </td>
    </tr>
</table>
