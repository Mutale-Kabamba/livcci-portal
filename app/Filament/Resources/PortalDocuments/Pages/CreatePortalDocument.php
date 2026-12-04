<?php

namespace App\Filament\Resources\PortalDocuments\Pages;

use App\Filament\Resources\PortalDocuments\PortalDocumentResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePortalDocument extends CreateRecord
{
    protected static string $resource = PortalDocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        return $data;
    }
}
