<?php

namespace App\Filament\Pages;

use App\Models\Budget;
use App\Models\CostCentre;
use App\Services\Finance\BudgetService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

class BudgetVsActual extends Page
{
    protected string $view = 'filament.admin.finance.budget-vs-actual';

    protected static ?string $slug = 'finance/budget-vs-actual';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 31;

    protected static ?string $title = 'Budget vs actual';

    #[Url]
    public ?int $year = null;

    #[Url]
    public ?int $budget = null;

    #[Url]
    public ?int $month = null;

    #[Url(as: 'centre')]
    public ?int $costCentre = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function mount(): void
    {
        $this->year ??= now()->year;
        $this->month ??= $this->year < now()->year ? 12 : ($this->year > now()->year ? 12 : now()->month);
    }

    public function updatedYear(): void
    {
        $this->budget = null;
    }

    public function getBudgets()
    {
        return Budget::where('year', $this->year)->orderByDesc('version')->get();
    }

    public function getBudget(): ?Budget
    {
        return ($this->budget ? Budget::where('year', $this->year)->find($this->budget) : null) ?? Budget::currentFor((int) $this->year);
    }

    public function getCostCentres()
    {
        return CostCentre::orderBy('code')->get();
    }

    public function getReport(): array
    {
        return app(BudgetService::class)->budgetVsActual($this->getBudget(), (int) $this->year, (int) $this->month, $this->costCentre ?: null);
    }
}
