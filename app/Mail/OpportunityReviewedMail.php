<?php

namespace App\Mail;

use App\Models\Opportunity;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OpportunityReviewedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Opportunity $opportunity)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->opportunity->status === Opportunity::STATUS_APPROVED
                ? 'LivCCI: Your opportunity is now live'
                : 'LivCCI: Your opportunity was not approved',
            from: new Address('livcci@oristudiozm.com', 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.opportunity-reviewed', with: [
            'opportunity' => $this->opportunity,
            'approved' => $this->opportunity->status === Opportunity::STATUS_APPROVED,
        ]);
    }
}
