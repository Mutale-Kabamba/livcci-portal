<?php

namespace App\Filament\Resources\ChamberEvents\Pages;

use App\Filament\Resources\ChamberEvents\ChamberEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChamberEvents extends ListRecords
{
    protected static string $resource = ChamberEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
