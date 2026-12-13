<?php

namespace App\Filament\Resources\Opportunities\Pages;

use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Models\Opportunity;
use Filament\Resources\Pages\CreateRecord;

class CreateOpportunity extends CreateRecord
{
    protected static string $resource = OpportunityResource::class;

    /** Posts created by an admin are published straight away. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, [
            'status' => Opportunity::STATUS_APPROVED,
            'submitted_by' => auth()->id(),
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);
    }
}
