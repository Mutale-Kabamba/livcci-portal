<?php

namespace App\Filament\Resources\TreasurerReports\Pages;

use App\Filament\Resources\TreasurerReports\TreasurerReportResource;
use Filament\Resources\Pages\EditRecord;

class EditTreasurerReport extends EditRecord
{
    protected static string $resource = TreasurerReportResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
