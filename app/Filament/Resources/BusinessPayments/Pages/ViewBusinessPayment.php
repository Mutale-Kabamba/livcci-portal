<?php

namespace App\Filament\Resources\BusinessPayments\Pages;

use App\Filament\Resources\BusinessPayments\BusinessPaymentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBusinessPayment extends ViewRecord
{
    protected static string $resource = BusinessPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
