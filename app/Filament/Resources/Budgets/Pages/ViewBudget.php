<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\Filament\Pages\BudgetVsActual;
use App\Filament\Resources\Budgets\BudgetResource;
use App\Models\Budget;
use App\Services\Finance\BudgetService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewBudget extends ViewRecord
{
    protected static string $resource = BudgetResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->year . ' · ' . $this->getRecord()->label();
    }

    private function reload(): void
    {
        $this->redirect(BudgetResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    protected function getHeaderActions(): array
    {
        return [
            BudgetResource::boardApproveAction()->after(fn () => $this->reload()),
            BudgetResource::agmApproveAction()->after(fn () => $this->reload()),
            Action::make('vsActual')->label('Budget vs actual')->icon(Heroicon::OutlinedChartBar)->color('gray')
                ->url(fn () => BudgetVsActual::getUrl(['year' => $this->getRecord()->year, 'budget' => $this->getRecord()->id])),
            Action::make('revise')->label('Revise')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                ->visible(fn () => $this->getRecord()->isApproved())
                ->requiresConfirmation()
                ->modalDescription('Copies this budget into a new draft version. It replaces this one once the Board approves it.')
                ->action(fn () => $this->redirect(BudgetResource::getUrl('view', ['record' => app(BudgetService::class)->revise($this->getRecord(), auth()->user())]))),
            Action::make('rename')->label('Rename')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->visible(fn () => $this->getRecord()->isDraft())
                ->fillForm(fn () => $this->getRecord()->only(['name', 'notes']))
                ->schema([TextInput::make('name')->required(), Textarea::make('notes')])
                ->action(fn (array $data) => $this->getRecord()->update($data)),
            DeleteAction::make()->label('Delete draft')->visible(fn () => $this->getRecord()->isDraft()),
        ];
    }
}
