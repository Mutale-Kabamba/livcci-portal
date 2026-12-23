<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** Weekly note to the Treasurer: assets whose insurance has lapsed or lapses within 30 days. */
class AssetInsuranceAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Collection $assets) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Asset insurance: ' . $this->assets->count() . ' ' . str('policy')->plural($this->assets->count()) . ' to renew',
            from: new Address(config('mail.from.address', 'livcci@oristudiozm.com'), 'LivCCI Finance'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.asset-insurance-alert', with: [
            'assets' => $this->assets,
            'url' => \App\Filament\Resources\FixedAssets\FixedAssetResource::getUrl('index', ['activeTab' => 'insurance']),
        ]);
    }
}
