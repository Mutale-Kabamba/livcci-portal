<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Models\FixedAsset;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFixedAsset extends EditRecord
{
    protected static string $resource = FixedAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (FixedAsset $record) => ! $record->isPosted())];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Values for a method that is not in use are cleared so they don't mislead later.
        if (($data['method'] ?? null) !== 'straight_line') {
            $data['useful_life_years'] = null;
        }
        if (($data['method'] ?? null) !== 'reducing_balance') {
            $data['rate'] = null;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
