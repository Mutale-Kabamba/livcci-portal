<?php

namespace App\Filament\Resources\ChamberEvents\Pages;

use App\Filament\Resources\ChamberEvents\ChamberEventResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewChamberEvent extends ViewRecord
{
    protected static string $resource = ChamberEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
