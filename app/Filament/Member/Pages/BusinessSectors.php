<?php

namespace App\Filament\Member\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BusinessSectors extends Page
{
    protected string $view = 'filament.member.pages.business-sectors';

    protected static ?string $slug = 'business-sectors';

    protected static ?string $navigationLabel = 'Business Sectors';

    protected static ?string $title = 'Key Economic Sectors & BDS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 2;
}
