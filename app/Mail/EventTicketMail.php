<?php

namespace App\Mail;

use App\Models\EventOrder;
use App\Models\EventTicket;
use App\Services\Events\TicketRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The confirmation: event details, a QR per ticket, the printable tickets (PDF), the receipt for paid
 * orders and a calendar invite. Sent to the buyer for the whole order, or to one attendee ($ticket).
 */
class EventTicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public EventOrder $order,
        public ?EventTicket $ticket = null,
        public bool $promoted = false,
    ) {}

    /** The tickets this email is about. */
    public function tickets(): Collection
    {
        $this->order->loadMissing(['event.sessions', 'tickets.ticketType']);

        return $this->ticket
            ? $this->order->tickets->where('id', $this->ticket->id)->values()
            : $this->order->tickets->where('status', '!=', EventTicket::STATUS_CANCELLED)->values();
    }

    private function validTickets(): Collection
    {
        return $this->tickets()->where('status', EventTicket::STATUS_VALID)->values();
    }

    public function envelope(): Envelope
    {
        $event = $this->order->event;
        $subject = match (true) {
            $this->promoted => 'A seat is yours: ' . $event->title,
            $this->validTickets()->isEmpty() => 'You are on the waitlist: ' . $event->title,
            default => 'Your ticket' . ($this->validTickets()->count() > 1 ? 's' : '') . ': ' . $event->title,
        };

        return new Envelope(
            subject: $subject,
            from: new Address(config('mail.from.address', 'livcci@oristudiozm.com'), 'LiVCCI Events'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-ticket',
            with: [
                'order' => $this->order,
                'event' => $this->order->event,
                'tickets' => $this->tickets(),
                'forAttendee' => $this->ticket !== null && ! $this->promoted,
                'promoted' => $this->promoted,
                'renderer' => app(TicketRenderer::class),
                'isBuyer' => $this->ticket === null,
            ],
        );
    }

    public function attachments(): array
    {
        $renderer = app(TicketRenderer::class);
        $out = [];

        $valid = $this->validTickets();
        if ($valid->isNotEmpty()) {
            $out[] = Attachment::fromData(fn () => $renderer->ticketsPdf($valid), 'tickets-' . $this->order->reference . '.pdf')
                ->withMime('application/pdf');
            $out[] = Attachment::fromData(fn () => $renderer->ics($this->order->event, $this->order), 'event.ics')
                ->withMime('text/calendar');
        }

        if ($this->ticket === null && filled($this->order->receipt_path) && Storage::disk('local')->exists($this->order->receipt_path)) {
            $out[] = Attachment::fromStorageDisk('local', $this->order->receipt_path)
                ->as('receipt-' . $this->order->receipt_number . '.pdf')
                ->withMime('application/pdf');
        }

        return $out;
    }
}
