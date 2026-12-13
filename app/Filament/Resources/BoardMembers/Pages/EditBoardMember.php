<?php

namespace App\Filament\Resources\BoardMembers\Pages;

use App\Filament\Resources\BoardMembers\BoardMemberResource;
use App\Support\SocialPlatforms;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBoardMember extends EditRecord
{
    protected static string $resource = BoardMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /** Links are stored as {platform: value}; the form edits them as platform rows. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['contact'] = SocialPlatforms::toRows($data['contact'] ?? []);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['contact'] = SocialPlatforms::fromRows($data['contact'] ?? []) ?: null;

        return $data;
    }
}
