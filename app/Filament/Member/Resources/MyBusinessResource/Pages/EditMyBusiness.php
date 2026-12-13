<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Filament\Member\Resources\MyBusinessResource;
use App\Filament\Support\RegistrationFields;
use App\Models\BusinessProfile;
use App\Services\BusinessDocumentService;
use Filament\Resources\Pages\EditRecord;

class EditMyBusiness extends EditRecord
{
    protected static string $resource = MyBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [ResubmitAction::make()];
    }

    /** @var array<string, list<string>> */
    private array $documentUploads = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...RegistrationFields::fillDocuments($this->record)];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->documentUploads = RegistrationFields::takeDocuments($data);
        if (isset($data['registration_category']) && blank(\App\Support\ApplicationRequirements::CATEGORIES[$data['registration_category']]['subtypes'] ?? null)) {
            $data['registration_subtype'] = null;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(BusinessDocumentService::class)->syncPaths($this->record, $this->documentUploads);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->record->verification_status === BusinessProfile::VERIFICATION_CHANGES
            ? 'Saved. Press "Resubmit for review" when you have made all the changes.'
            : 'Saved';
    }
}
