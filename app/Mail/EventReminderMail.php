<?php

namespace App\Mail;

use App\Models\ChamberEvent;
use App\Models\EventOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The day-before reminder, for ticket holders and for people interested in a partner's event. */
class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ChamberEvent $event, public string $name, public ?EventOrder $order = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reminder: ' . $this->event->title . ' is tomorrow',
            from: new Address(config('mail.from.address', 'livcci@oristudiozm.com'), 'LiVCCI Events'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-reminder', with: [
            'event' => $this->event,
            'name' => $this->name,
            'order' => $this->order,
        ]);
    }
}
