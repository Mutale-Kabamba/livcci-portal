<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\Filament\Resources\Budgets\BudgetResource;
use App\Services\Finance\BudgetService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBudget extends CreateRecord
{
    protected static string $resource = BudgetResource::class;

    protected static ?string $title = 'New budget';

    protected function handleRecordCreation(array $data): Model
    {
        return app(BudgetService::class)->create((int) $data['year'], $data['name'], $data['source'] ?? 'empty', (float) ($data['uplift'] ?? 0), auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
