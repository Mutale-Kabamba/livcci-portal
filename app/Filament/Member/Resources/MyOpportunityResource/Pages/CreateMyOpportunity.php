<?php

namespace App\Filament\Member\Resources\MyOpportunityResource\Pages;

use App\Filament\Member\Resources\MyOpportunityResource;
use App\Models\BusinessProfile;
use App\Models\Opportunity;
use Filament\Resources\Pages\CreateRecord;

class CreateMyOpportunity extends CreateRecord
{
    protected static string $resource = MyOpportunityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Only the member's own business can be named as the poster.
        $business = BusinessProfile::where('user_id', auth()->id())->findOrFail($data['business_profile_id']);

        return array_merge($data, [
            'organisation' => $business->company_name,
            'status' => Opportunity::STATUS_PENDING,
            'submitted_by' => auth()->id(),
            'rejection_reason' => null,
        ]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Submitted for review';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
