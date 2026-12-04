<?php

namespace App\Filament\Resources\BusinessPayments\Pages;

use App\Filament\Resources\BusinessPayments\BusinessPaymentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBusinessPayment extends EditRecord
{
    protected static string $resource = BusinessPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
