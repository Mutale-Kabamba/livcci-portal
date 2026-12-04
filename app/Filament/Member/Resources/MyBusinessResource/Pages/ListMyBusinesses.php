<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Filament\Member\Resources\MyBusinessResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMyBusinesses extends ListRecords
{
    protected static string $resource = MyBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('registerBusiness')
                ->label('Register Business')
                ->icon(Heroicon::OutlinedPlus)
                ->url(route('profile.business.create')),
        ];
    }
}
