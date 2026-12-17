<?php

namespace App\Filament\Resources\TreasurerReports\Pages;

use App\Filament\Resources\TreasurerReports\TreasurerReportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTreasurerReport extends CreateRecord
{
    protected static string $resource = TreasurerReportResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['created_by' => auth()->id()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
