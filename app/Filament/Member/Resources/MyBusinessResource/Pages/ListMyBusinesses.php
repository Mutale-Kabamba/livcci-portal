<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Filament\Member\Actions\AddBusinessAction;
use App\Filament\Member\Resources\MyBusinessResource;
use Filament\Resources\Pages\ListRecords;

class ListMyBusinesses extends ListRecords
{
    protected static string $resource = MyBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AddBusinessAction::make('registerBusiness', 'Register Business')->color('primary'),
        ];
    }
}
