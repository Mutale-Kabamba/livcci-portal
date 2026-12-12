<?php

namespace App\Filament\Resources\BusinessProfiles\Pages;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBusinessProfile extends CreateRecord
{
    protected static string $resource = BusinessProfileResource::class;

    protected function afterCreate(): void
    {
        // Listing follows the two approvals; a manual hold (suspended/deactivated) is respected.
        $this->record->syncListing();
    }
}
