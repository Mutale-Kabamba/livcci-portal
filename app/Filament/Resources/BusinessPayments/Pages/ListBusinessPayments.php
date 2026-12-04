<?php

namespace App\Filament\Resources\BusinessPayments\Pages;

use App\Filament\Resources\BusinessPayments\BusinessPaymentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBusinessPayments extends ListRecords
{
    protected static string $resource = BusinessPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
