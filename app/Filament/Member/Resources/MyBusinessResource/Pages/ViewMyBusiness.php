<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Filament\Member\Resources\MyBusinessResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMyBusiness extends ViewRecord
{
    protected static string $resource = MyBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ResubmitAction::make(),
            EditAction::make()
                ->label(fn (): string => $this->record->verification_status === \App\Models\BusinessProfile::VERIFICATION_CHANGES ? 'Make changes' : 'Edit')
                ->color(fn (): string => $this->record->verification_status === \App\Models\BusinessProfile::VERIFICATION_CHANGES ? 'warning' : 'gray'),
        ];
    }
}
