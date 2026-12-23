<?php

namespace App\Mail;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BusinessProfile $profile, public BusinessPayment $payment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'LivCCI: We could not approve your payment',
            from: new Address((string) config('mail.from.address', 'admin@oristudiozm.com'), 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-rejected', with: [
            'profile' => $this->profile,
            'payment' => $this->payment,
        ]);
    }
}
