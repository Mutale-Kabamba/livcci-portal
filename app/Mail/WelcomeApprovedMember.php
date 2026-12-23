<?php

namespace App\Mail;

use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeApprovedMember extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BusinessProfile $profile)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to LivCCI - Membership Approved',
            from: new Address((string) config('mail.from.address', 'admin@oristudiozm.com'), 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome-approved-member',
            with: [
                'profile' => $this->profile,
            ],
        );
    }

    public function attachments(): array
    {
        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(function (): string {
                $issueDate = now();
                $validUntil = now()->endOfYear();

                return \Barryvdh\DomPDF\Facade\Pdf::loadView('emails.certificate', [
                    'profile' => $this->profile,
                    'issueDate' => $issueDate,
                    'validUntil' => $validUntil,
                ])->setPaper('a4', 'landscape')->output();
            }, 'LivCCI-Membership-Certificate.pdf')->withMime('application/pdf'),
        ];
    }
}
