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

    protected static ?string $navigationLabel = 'Strategic Goals';

    protected static ?string $title = '2026–2030 Strategic Goals';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 3;
}
