<?php

namespace App\Filament\Resources\PortalDocuments\Pages;

use App\Filament\Resources\PortalDocuments\PortalDocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPortalDocument extends EditRecord
{
    protected static string $resource = PortalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
