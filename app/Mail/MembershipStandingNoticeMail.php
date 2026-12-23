<?php

namespace App\Mail;

use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notices required by Constitution 7.7.2: suspension/default notice, and termination.
 */
class MembershipStandingNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SUSPENDED = 'suspended';
    public const TERMINATED = 'terminated';

    public function __construct(
        public BusinessProfile $profile,
        public string $notice,
        public float $outstanding,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->notice === self::TERMINATED
                ? 'LivCCI Membership Terminated: Reinstatement Window Open'
                : 'LivCCI Notice of Subscription Default and Suspension',
            from: new Address((string) config('mail.from.address', 'admin@oristudiozm.com'), 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.membership-standing-notice',
            with: [
                'profile' => $this->profile,
                'notice' => $this->notice,
                'outstanding' => $this->outstanding,
            ],
        );
    }

    public function attachments(): array
    {
        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(
                fn (): string => app(\App\Services\InvoiceService::class)->renderInvoicePdf(
                    $this->profile,
                    null,
                    $this->outstanding > 0 ? $this->outstanding : null,
                ),
                'LivCCI-Outstanding-Invoice.pdf',
            )->withMime('application/pdf'),
        ];
    }
}
