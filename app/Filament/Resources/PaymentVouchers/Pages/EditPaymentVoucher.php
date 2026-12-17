<?php

namespace App\Filament\Resources\PaymentVouchers\Pages;

use App\Filament\Resources\PaymentVouchers\PaymentVoucherResource;
use App\Services\Finance\PaymentVoucherService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPaymentVoucher extends EditRecord
{
    protected static string $resource = PaymentVoucherResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lines'] = $this->getRecord()->lines()->get()
            ->map(fn ($l) => $l->only(['account_id', 'cost_centre_id', 'description', 'amount']))->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(PaymentVoucherService::class)->saveDraft($data, $data['lines'] ?? [], $record, auth()->user());
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.lines' => collect($e->errors())->flatten()->all()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
