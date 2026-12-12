<?php

namespace App\Filament\Resources\BusinessPayments\Pages;

use App\Filament\Resources\BusinessPayments\BusinessPaymentResource;
use App\Services\PaymentSettlementService;
use Filament\Resources\Pages\CreateRecord;

class CreateBusinessPayment extends CreateRecord
{
    protected static string $resource = BusinessPaymentResource::class;

    protected bool $approveNow = true;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->approveNow = (bool) ($data['approve_now'] ?? true);
        unset($data['approve_now']);

        // Never insert a payment as "verified" directly: that skips the receipt, invoice and balance updates.
        return [...$data, 'gateway' => 'manual', 'status' => 'pending_verification'];
    }

    protected function afterCreate(): void
    {
        if ($this->approveNow) {
            app(PaymentSettlementService::class)->settleVerifiedPayment(
                payment: $this->record,
                autoApprove: true,
                verifiedBy: auth()->id(),
            );
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->approveNow ? 'Payment recorded and approved. Receipt issued.' : 'Payment recorded. Approve it from the payments list.';
    }
}
