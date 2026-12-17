<?php

namespace App\Filament\Resources\TreasurerReports\Pages;

use App\Filament\Resources\TreasurerReports\TreasurerReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTreasurerReports extends ListRecords
{
    protected static string $resource = TreasurerReportResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Start a report')];
    }
}
