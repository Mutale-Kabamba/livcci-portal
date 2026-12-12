<?php

namespace App\Filament\Resources\StrategicPillars\Pages;

use App\Filament\Resources\StrategicPillars\StrategicPillarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStrategicPillars extends ListRecords
{
    protected static string $resource = StrategicPillarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
