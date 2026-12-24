<?php

namespace App\Filament\Resources\BusinessProfiles\Pages;

use App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions;
use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBusinessProfile extends ViewRecord
{
    protected static string $resource = BusinessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ApprovalActions::sendVerificationReminder(),
            ApprovalActions::approveDetails(),
            ApprovalActions::recheckDocuments(),
            ApprovalActions::reinstateMember(),
            ApprovalActions::viewPop(),
            ApprovalActions::approvePayment(),
            ApprovalActions::rejectPayment(),
            ApprovalActions::requestChanges(),
            EditAction::make()->color('gray'),
        ];
    }
}
