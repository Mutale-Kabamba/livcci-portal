<?php

namespace App\Filament\Resources\PortalDocuments\Pages;

use App\Filament\Resources\PortalDocuments\PortalDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPortalDocuments extends ListRecords
{
    protected static string $resource = PortalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Upload Document'),
        ];
    }
}
