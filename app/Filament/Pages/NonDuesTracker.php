<?php

namespace App\Filament\Pages;

use App\Models\FinanceAuditLog;
use App\Models\Setting;
use App\Services\Finance\RevenueReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Financial sustainability: non-membership income against the path to 45% by 2030. */
class NonDuesTracker extends Page
{
    protected string $view = 'filament.admin.finance.non-dues';

    protected static ?string $slug = 'finance/non-dues-tracker';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 46;

    protected static ?string $title = 'Non-dues revenue tracker';

    public int $from = 2026;

    public int $to = 2030;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function getRows(): array
    {
        return app(RevenueReportService::class)->nonDuesTracker($this->from, $this->to);
    }

    protected function getHeaderActions(): array
    {
        $years = range(2027, 2030);

        return [
            Action::make('targets')->label('Set yearly targets')->icon(Heroicon::OutlinedFlag)->color('gray')
                ->fillForm(fn () => collect($years)->mapWithKeys(fn ($y) => ["y{$y}" => (RevenueReportService::target($y) ?? 0) * 100])->all())
                ->schema(collect($years)->map(fn ($y) => TextInput::make("y{$y}")->label("{$y} target (% of income from non-dues)")->numeric()->minValue(0)->maxValue(100)->required())->all())
                ->action(function (array $data) use ($years) {
                    foreach ($years as $y) {
                        Setting::put("finance.non_dues_target.{$y}", round((float) $data["y{$y}"] / 100, 4));
                    }
                    FinanceAuditLog::record('targets.updated', 'Non-dues targets: ' . collect($years)->map(fn ($y) => "{$y} " . $data["y{$y}"] . '%')->implode(', '));
                    Notification::make()->success()->title('Targets saved')->send();
                }),
        ];
    }
}
