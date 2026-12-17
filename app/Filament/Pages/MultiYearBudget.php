<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Budgets\BudgetResource;
use App\Services\Finance\BudgetService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

/** Strategic Plan period at a glance: budgets and actuals per year, the non-dues target, and spending per pillar. */
class MultiYearBudget extends Page
{
    protected string $view = 'filament.admin.finance.multi-year';

    protected static ?string $slug = 'finance/multi-year-budget';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 32;

    protected static ?string $title = 'Strategic Plan budget 2027–2030';

    protected static ?string $navigationLabel = 'Multi-year budget';

    #[Url]
    public int $from = 2027;

    #[Url]
    public int $to = 2030;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function getYears(): array
    {
        $to = max($this->from, min($this->to, $this->from + 9));

        return app(BudgetService::class)->multiYear($this->from, $to);
    }

    public function getPillars(): array
    {
        return BudgetService::pillarOptions();
    }

    public function budgetUrl(int $id): string
    {
        return BudgetResource::getUrl('view', ['record' => $id]);
    }
}
