<?php

namespace App\Services\Events;

use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventTicket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Builds what a ticket holder receives: QR image, printable ticket PDF, receipt PDF and calendar file.
 * QR images need endroid/qr-code; without it the ticket code is printed large instead, which the
 * check-in screen accepts just the same.
 */
class TicketRenderer
{
    public static function qrAvailable(): bool
    {
        return class_exists(\Endroid\QrCode\Builder\Builder::class);
    }

    /** PNG data URI of the ticket's QR code (encodes the verify URL), or null when QR is unavailable. */
    public function qrDataUri(EventTicket $ticket, int $size = 300): ?string
    {
        return $this->qrPng($ticket->verifyUrl(), $size, asDataUri: true);
    }

    /** Raw PNG bytes, e.g. to embed inline in an email. */
    public function qrPngBytes(EventTicket $ticket, int $size = 300): ?string
    {
        return $this->qrPng($ticket->verifyUrl(), $size, asDataUri: false);
    }

    private function qrPng(string $data, int $size, bool $asDataUri): ?string
    {
        if (! self::qrAvailable()) {
            return null;
        }

        try {
            $builder = new \Endroid\QrCode\Builder\Builder(
                writer: new \Endroid\QrCode\Writer\PngWriter(),
                data: $data,
                size: $size,
                margin: 10,
            );
            $result = $builder->build();

            return $asDataUri ? $result->getDataUri() : $result->getString();
        } catch (\Throwable $e) {
            Log::warning('QR code generation failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /** One page per ticket, sized to print on A6 (or 4 to an A4 sheet). */
    public function ticketsPdf(Collection $tickets): string
    {
        $tickets->loadMissing(['event', 'ticketType', 'order']);

        return Pdf::loadView('pdfs.event-ticket', [
            'tickets' => $tickets,
            'qr' => $tickets->mapWithKeys(fn (EventTicket $t) => [$t->id => $this->qrDataUri($t, 360)]),
        ])->setPaper('a6', 'portrait')->output();
    }

    public function receiptPdf(EventOrder $order): string
    {
        $order->loadMissing(['event', 'tickets.ticketType', 'receiver']);

        return Pdf::loadView('pdfs.event-receipt', ['order' => $order])->setPaper('a4', 'portrait')->output();
    }

    /** Receipts carry payer details, so they live on the private disk and are served through signed routes. */
    public function storeReceipt(EventOrder $order): string
    {
        $path = 'event-receipts/' . $order->reference . '.pdf';
        Storage::disk('local')->put($path, $this->receiptPdf($order));

        return $path;
    }

    public function ics(ChamberEvent $event, ?EventOrder $order = null): string
    {
        $start = $event->startsAt()?->copy()->utc();
        $end = ($event->ends_at ?? $start?->copy()->addHours(2))?->copy()->utc();
        $esc = fn (?string $v) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $v);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//LiVCCI//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-' . $event->id . ($order ? '-' . $order->reference : '') . '@livcci',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
        ];

        if ($start && $event->starts_at) {
            $lines[] = 'DTSTART:' . $start->format('Ymd\THis\Z');
            $lines[] = 'DTEND:' . $end->format('Ymd\THis\Z');
        } elseif ($event->event_date) {
            $lines[] = 'DTSTART;VALUE=DATE:' . $event->event_date->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . ($event->event_end_date ?? $event->event_date)->copy()->addDay()->format('Ymd');
        }

        $lines[] = 'SUMMARY:' . $esc($event->title);
        if ($event->venue) {
            $lines[] = 'LOCATION:' . $esc($event->venue);
        }
        $lines[] = 'DESCRIPTION:' . $esc(trim(strip_tags((string) $event->description) . ($order ? "\n\nBooking: " . $order->reference : '')));
        $lines[] = 'URL:' . $event->publicUrl();
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }
}
