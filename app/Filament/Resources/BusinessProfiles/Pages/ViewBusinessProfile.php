<?php

namespace App\Filament\Resources\BusinessProfiles\Pages;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBusinessProfile extends ViewRecord
{
    protected static string $resource = BusinessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::approveDetails(),
            \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::requestChanges(),
            EditAction::make()->color('gray'),
        ];
    }
}
