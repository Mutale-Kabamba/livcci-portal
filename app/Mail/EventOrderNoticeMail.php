<?php

namespace App\Mail;

use App\Models\EventOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Short notices about a booking: how to pay at the office, cancelled, refunded. */
class EventOrderNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public const PAY_AT_OFFICE = 'pay_at_office';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    public function __construct(public EventOrder $order, public string $kind) {}

    public function envelope(): Envelope
    {
        $title = $this->order->event->title;

        return new Envelope(
            subject: match ($this->kind) {
                self::PAY_AT_OFFICE => 'Seats held, please pay at the LiVCCI office: ' . $title,
                self::REFUNDED => 'Refund recorded: ' . $title,
                default => 'Booking cancelled: ' . $title,
            },
            from: new Address(config('mail.from.address', 'livcci@oristudiozm.com'), 'LiVCCI Events'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-order-notice', with: [
            'order' => $this->order,
            'event' => $this->order->event,
            'kind' => $this->kind,
        ]);
    }
}
