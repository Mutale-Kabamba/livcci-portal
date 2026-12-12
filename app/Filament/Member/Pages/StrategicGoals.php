<?php

namespace App\Filament\Member\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StrategicGoals extends Page
{
    protected string $view = 'filament.member.pages.strategic-goals';

    protected static ?string $slug = 'strategic-goals';

    protected static ?string $navigationLabel = 'Strategic Plan';

    protected static ?string $title = 'Strategic Plan 2027–2030';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 3;

    protected function getViewData(): array
    {
        $chamber = app(\App\Services\ChamberContentService::class);

        return [
            'pillars' => $chamber->pillars(),
            'objective' => $chamber->section('strategic-goals', 'overall_objective'),
            'documents' => $chamber->governanceDocuments(),
        ];
    }
}
