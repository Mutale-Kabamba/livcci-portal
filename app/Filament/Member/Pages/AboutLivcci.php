<?php

namespace App\Filament\Member\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class AboutLivcci extends Page
{
    protected string $view = 'filament.member.pages.about-livcci';

    protected static ?string $slug = 'about-livcci';

    protected static ?string $navigationLabel = 'About LivCCI';

    protected static ?string $title = 'About LivCCI & Secretariat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Resources';

    protected static ?int $navigationSort = 5;

    protected function getViewData(): array
    {
        $chamber = app(\App\Services\ChamberContentService::class);
        $about = $chamber->page('about');

        return [
            'about' => $about,
            'documents' => $chamber->governanceDocuments(),
        ];
    }
}
