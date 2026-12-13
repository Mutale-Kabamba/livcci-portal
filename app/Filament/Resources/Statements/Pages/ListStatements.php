<?php

namespace App\Filament\Resources\Statements\Pages;

use App\Filament\Resources\Statements\StatementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStatements extends ListRecords
{
    protected static string $resource = StatementResource::class;

    protected ?string $subheading = 'Messages from Chamber leaders and selected members, shown in the slider on the home page. Drag rows to reorder.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add statement')];
    }
}
