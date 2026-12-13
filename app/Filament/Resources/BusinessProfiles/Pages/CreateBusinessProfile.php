<?php

namespace App\Filament\Resources\BusinessProfiles\Pages;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBusinessProfile extends CreateRecord
{
    protected static string $resource = BusinessProfileResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Every new member owes the one-time registration fee, including businesses an admin adds.
        if (! isset($data['registration_fee']) || $data['registration_fee'] === '') {
            $data['registration_fee'] = app(\App\Services\ChamberContentService::class)->registrationFee();
        }
        $data['registration_fee_paid'] ??= 0;

        return $data;
    }

    protected function afterCreate(): void
    {
        // Listing follows the two approvals; a manual hold (suspended/deactivated) is respected.
        $this->record->syncListing();
    }
}
