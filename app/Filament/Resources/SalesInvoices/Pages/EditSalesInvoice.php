<?php

namespace App\Filament\Resources\SalesInvoices\Pages;

use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Services\Finance\SalesInvoiceService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditSalesInvoice extends EditRecord
{
    protected static string $resource = SalesInvoiceResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lines'] = $this->getRecord()->lines()->get()
            ->map(fn ($l) => $l->only(['service_id', 'description', 'quantity', 'unit_price', 'account_id', 'cost_centre_id']))->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(SalesInvoiceService::class)->saveDraft($data, $data['lines'] ?? [], $record, auth()->user());
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.lines' => collect($e->errors())->flatten()->all()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
