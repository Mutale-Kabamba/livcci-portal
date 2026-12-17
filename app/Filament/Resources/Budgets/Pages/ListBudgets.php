<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\Filament\Pages\MultiYearBudget;
use App\Filament\Resources\Budgets\BudgetResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListBudgets extends ListRecords
{
    protected static string $resource = BudgetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('multiYear')->label('2027–2030 view')->icon(Heroicon::OutlinedPresentationChartLine)->color('gray')->url(MultiYearBudget::getUrl()),
            CreateAction::make()->label('New budget'),
        ];
    }
}
