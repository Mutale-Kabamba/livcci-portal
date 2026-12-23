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
            from: new Address((string) config('mail.from.address', 'admin@oristudiozm.com'), 'LivCCI Secretariat'),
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
        if ($disk) {
            return [
                \Illuminate\Mail\Mailables\Attachment::fromStorageDisk($disk, $this->receiptPdfPath)
                    ->as('payment-receipt.pdf')
                    ->withMime('application/pdf'),
            ];
        }

        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(function (): string {
                $payment = $this->profile->payments()
                    ->where('status', 'verified')
                    ->latest('id')
                    ->first();

                if (! $payment) {
                    $payment = new \App\Models\BusinessPayment([
                        'profile_id' => $this->profile->id,
                        'amount' => $this->amount,
                        'payment_method' => $this->paymentMethod,
                        'reference' => $this->reference,
                        'payment_date' => now()->toDateString(),
                        'status' => 'verified',
                    ]);
                    $payment->receipt_number = 'RCP-' . now()->format('Y') . '-' . str_pad((string) $this->profile->id, 4, '0', STR_PAD_LEFT);
                    $payment->verified_at = now();
                }

                return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.payment-receipt', [
                    'profile' => $this->profile,
                    'payment' => $payment,
                ])->setPaper('a4', 'portrait')->output();
            }, 'payment-receipt.pdf')->withMime('application/pdf'),
        ];
    }
}
