<?php

namespace App\Filament\Member\Resources\MyOpportunityResource\Pages;

use App\Filament\Member\Resources\MyOpportunityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMyOpportunities extends ListRecords
{
    protected static string $resource = MyOpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Post an opportunity'),
        ];
    }

    public function getSubheading(): ?string
    {
        return MyOpportunityResource::canCreate()
            ? 'New and edited posts are reviewed by the Secretariat before they appear on the public Opportunities page.'
            : 'Register a business first; opportunities are posted on behalf of one of your businesses.';
    }
}
