<?php

namespace App\Filament\Resources\ChamberEvents\Pages;

use App\Filament\Resources\ChamberEvents\ChamberEventResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditChamberEvent extends EditRecord
{
    protected static string $resource = ChamberEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
