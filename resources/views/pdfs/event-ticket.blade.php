@php
    /** @var \Illuminate\Support\Collection<\App\Models\EventTicket> $tickets */
    $logo = \App\Support\PdfAssets::logoDataUri('logo.png');
    $tz = \App\Models\ChamberEvent::TZ;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tickets</title>
    <style>
        @page { margin: 14px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 9px; margin: 0; }
        .ticket { border: 1.5px solid #1D2A68; border-radius: 8px; overflow: hidden; height: 386px; position: relative; }
        .page-break { page-break-after: always; }
        .head { background: #1D2A68; color: #fff; padding: 8px 10px; border-bottom: 3px solid #F4B223; }
        .head table { width: 100%; border-collapse: collapse; }
        .eyebrow { color: #F4B223; font-size: 7px; letter-spacing: 1.5px; text-transform: uppercase; font-weight: bold; }
        .title { font-size: 12px; font-weight: bold; line-height: 1.25; margin-top: 2px; }
        .body { padding: 8px 10px; }
        .qr { text-align: center; margin: 4px 0 2px; }
        .code-big { display: inline-block; margin: 26px 0; padding: 14px 16px; background: #1D2A68; color: #fff; font-family: DejaVu Sans Mono, monospace; font-size: 20px; font-weight: bold; letter-spacing: 2px; border-radius: 6px; }
        .name { font-size: 13px; font-weight: bold; text-align: center; margin-top: 2px; }
        .type { text-align: center; color: #6b7280; margin-top: 1px; }
        .code { text-align: center; font-family: DejaVu Sans Mono, monospace; font-size: 11px; font-weight: bold; letter-spacing: 2px; color: #1D2A68; margin-top: 4px; }
        .meta { width: 100%; border-collapse: collapse; margin-top: 8px; border-top: 1px dashed #cbd5e1; }
        .meta td { padding: 3px 0; vertical-align: top; }
        .meta .k { color: #6b7280; width: 26%; }
        .meta .v { font-weight: bold; }
        .foot { position: absolute; bottom: 6px; left: 10px; right: 10px; text-align: center; font-size: 6.5px; color: #9ca3af; }
    </style>
</head>
<body>
@foreach ($tickets as $t)
    @php $event = $t->event; @endphp
    <div class="ticket">
        <div class="head">
            <table><tr>
                <td style="width: 30px;">@if (filled($logo))<img src="{{ $logo }}" style="width: 26px; height: 26px;">@endif</td>
                <td>
                    <div class="eyebrow">Admit one · {{ $event->organiserName() === 'Livingstone Chamber of Commerce & Industry' ? 'LivCCI' : $event->organiserName() }}</div>
                    <div class="title">{{ \Illuminate\Support\Str::limit($event->title, 70) }}</div>
                </td>
            </tr></table>
        </div>
        <div class="body">
            <div class="qr">
                @if ($qr[$t->id] ?? null)
                    <img src="{{ $qr[$t->id] }}" style="width: 150px; height: 150px;">
                @else
                    <span class="code-big">{{ $t->code }}</span>
                @endif
            </div>
            <div class="name">{{ $t->attendee_name }}</div>
            <div class="type">{{ $t->ticketType?->name ?? 'Ticket' }}@if ((float) $t->price > 0) · K{{ number_format((float) $t->price, 2) }}@endif</div>
            <div class="code">{{ $t->code }}</div>
            <table class="meta">
                <tr><td class="k">When</td><td class="v">{{ $event->whenLabel() }}</td></tr>
                @if ($event->venue)<tr><td class="k">Where</td><td class="v">{{ $event->venue }}</td></tr>@endif
                <tr><td class="k">Booking</td><td class="v">{{ $t->order->reference }}</td></tr>
            </table>
        </div>
        <div class="foot">Valid for one entry. Present this ticket or its QR code at the door. Issued by LivCCI · livcci2019@gmail.com</div>
    </div>
    @if (! $loop->last)<div class="page-break"></div>@endif
@endforeach
</body>
</html>
