<?php

namespace App\Filament\Resources\BoardMembers\Pages;

use App\Filament\Resources\BoardMembers\BoardMemberResource;
use App\Support\SocialPlatforms;
use Filament\Resources\Pages\CreateRecord;

class CreateBoardMember extends CreateRecord
{
    protected static string $resource = BoardMemberResource::class;

    /** The form edits links as platform rows; store them as {platform: value}. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['contact'] = SocialPlatforms::fromRows($data['contact'] ?? []) ?: null;

        return $data;
    }
}
