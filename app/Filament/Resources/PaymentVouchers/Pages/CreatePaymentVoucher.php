<?php

namespace App\Filament\Resources\PaymentVouchers\Pages;

use App\Filament\Resources\PaymentVouchers\PaymentVoucherResource;
use App\Services\Finance\PaymentVoucherService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePaymentVoucher extends CreateRecord
{
    protected static string $resource = PaymentVoucherResource::class;

    protected static ?string $title = 'New payment voucher';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PaymentVoucherService::class)->saveDraft($data, $data['lines'] ?? [], null, auth()->user());
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.lines' => collect($e->errors())->flatten()->all()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
