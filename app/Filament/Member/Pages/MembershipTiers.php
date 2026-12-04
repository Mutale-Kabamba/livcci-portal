<?php

namespace App\Filament\Member\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MembershipTiers extends Page
{
    protected string $view = 'filament.member.pages.membership-tiers';

    protected static ?string $slug = 'membership-tiers';

    protected static ?string $navigationLabel = 'Membership Tiers';

    protected static ?string $title = 'Membership Tiers & Benefits';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 1;
}
