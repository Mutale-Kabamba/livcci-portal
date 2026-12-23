<?php

namespace App\Mail;

use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BusinessVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public const APPROVED = 'approved';
    public const CHANGES = 'changes';

    public function __construct(public BusinessProfile $profile, public string $kind)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->kind === self::APPROVED
                ? 'LivCCI: Your business details have been approved'
                : 'LivCCI: Please update your business details',
            from: new Address((string) config('mail.from.address', 'admin@oristudiozm.com'), 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.business-verification', with: [
            'profile' => $this->profile,
            'kind' => $this->kind,
            'issues' => collect($this->profile->verification_issues ?? [])
                ->map(fn ($key) => BusinessProfile::VERIFICATION_ISSUES[$key] ?? $key)->all(),
            'blockers' => $this->profile->listingBlockers(),
        ]);
    }
}
