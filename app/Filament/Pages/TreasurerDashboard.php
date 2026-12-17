<?php

namespace App\Filament\Pages;

use App\Services\Finance\TreasurerDashboardService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** The Treasurer's home page: cash, debtors, the year against budget, and what needs attention. */
class TreasurerDashboard extends Page
{
    protected string $view = 'filament.admin.finance.dashboard';

    protected static ?string $slug = 'finance/dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Treasurer dashboard';

    protected static ?string $navigationLabel = 'Treasurer dashboard';

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function getData(): array
    {
        return app(TreasurerDashboardService::class)->build();
    }
}
