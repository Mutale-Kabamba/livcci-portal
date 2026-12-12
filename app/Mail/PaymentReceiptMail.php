<?php

namespace App\Mail;

use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BusinessProfile $profile,
        public float $amount,
        public string $paymentDate,
        public string $paymentMethod,
        public ?string $reference = null,
        public ?string $receiptPdfPath = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'LivCCI Payment Receipt - ' . $this->profile->company_name,
            from: new Address('livcci@oristudiozm.com', 'LivCCI Secretariat'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-receipt',
            with: [
                'profile' => $this->profile,
                'amount' => $this->amount,
                'paymentDate' => $this->paymentDate,
                'paymentMethod' => $this->paymentMethod,
                'reference' => $this->reference,
            ],
        );
    }

    public function attachments(): array
    {
        $disk = collect(['local', 'public'])->first(fn (string $d): bool => filled($this->receiptPdfPath) && \Illuminate\Support\Facades\Storage::disk($d)->exists($this->receiptPdfPath));
        if (! $disk) {
            return [];
        }

        return [
            \Illuminate\Mail\Mailables\Attachment::fromStorageDisk($disk, $this->receiptPdfPath)
                ->as('payment-receipt.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
