<?php

namespace App\Filament\Member\Resources\MyOpportunityResource\Pages;

use App\Filament\Member\Resources\MyOpportunityResource;
use App\Models\BusinessProfile;
use App\Models\Opportunity;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMyOpportunity extends EditRecord
{
    protected static string $resource = MyOpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    public function getSubheading(): ?string
    {
        return match ($this->record->status) {
            Opportunity::STATUS_REJECTED => 'Not approved: ' . $this->record->rejection_reason . ' Saving sends it for review again.',
            Opportunity::STATUS_APPROVED => 'This post is live. Saving changes sends it for review again; it is hidden until approved.',
            default => 'Waiting for review by the Secretariat.',
        };
    }

    /** Any change goes back through review. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $business = BusinessProfile::where('user_id', auth()->id())->findOrFail($data['business_profile_id']);

        return array_merge($data, [
            'organisation' => $business->company_name,
            'status' => Opportunity::STATUS_PENDING,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Saved and sent for review';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
