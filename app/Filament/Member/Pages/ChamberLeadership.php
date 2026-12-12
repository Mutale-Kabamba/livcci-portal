<?php

namespace App\Filament\Member\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ChamberLeadership extends Page
{
    protected string $view = 'filament.member.pages.chamber-leadership';

    protected static ?string $slug = 'chamber-leadership';

    protected static ?string $navigationLabel = 'Chamber Leadership';

    protected static ?string $title = 'Chamber Leadership';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 4;

    protected function getViewData(): array
    {
        $chamber = app(\App\Services\ChamberContentService::class);

        return [
            'groups' => $chamber->boardGroups(),
            'committees' => $chamber->committees(),
            'terms' => $chamber->section('leadership', 'terms'),
        ];
    }
}
