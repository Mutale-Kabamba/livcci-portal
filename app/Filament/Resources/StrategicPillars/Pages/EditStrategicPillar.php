<?php

namespace App\Filament\Resources\StrategicPillars\Pages;

use App\Filament\Resources\StrategicPillars\StrategicPillarResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStrategicPillar extends EditRecord
{
    protected static string $resource = StrategicPillarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
