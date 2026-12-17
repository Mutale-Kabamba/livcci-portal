<?php

namespace App\Filament\Pages;

use App\Models\FinancialYear;
use App\Services\Finance\FinancialStatementsService;
use Barryvdh\DomPDF\Facade\Pdf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

/** Income & Expenditure statement and Balance Sheet, with the previous year beside them. */
class FinancialStatements extends Page
{
    protected string $view = 'filament.admin.finance.statements';

    protected static ?string $slug = 'finance/statements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 12;

    protected static ?string $title = 'Financial statements';

    #[Url]
    public ?int $year = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function mount(): void
    {
        $this->year ??= now()->month <= 3 && FinancialYear::where('year', now()->year - 1)->exists() ? now()->year - 1 : now()->year;
    }

    public function getFinancialYear(): FinancialYear
    {
        return FinancialYear::where('year', $this->year)->first()
            ?? new FinancialYear(['year' => $this->year, 'starts_on' => "{$this->year}-01-01", 'ends_on' => "{$this->year}-12-31", 'status' => FinancialYear::OPEN]);
    }

    public function getYears(): array
    {
        return FinancialYear::orderByDesc('year')->pluck('year')->push(now()->year)->unique()->sortDesc()->values()->all();
    }

    public static function data(FinancialYear $year): array
    {
        $service = app(FinancialStatementsService::class);

        return ['fy' => $year, 'ie' => $service->incomeAndExpenditure($year), 'bs' => $service->balanceSheet($year), 'changes' => $year->exists ? $service->changesSinceClosing($year) : []];
    }

    public static function pdf(FinancialYear $year)
    {
        $pdf = Pdf::loadView('pdfs.financial-statements', self::data($year))->setPaper('a4');

        return response()->streamDownload(fn () => print($pdf->output()), "financial-statements-{$year->year}.pdf");
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->action(fn () => self::pdf($this->getFinancialYear())),
            Action::make('csv')->label('CSV')->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->action(function () {
                    $year = $this->getFinancialYear();
                    $rows = app(FinancialStatementsService::class)->rows($year);

                    return response()->streamDownload(function () use ($rows, $year) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Statement', 'Section', 'Group', 'Account', (string) $year->year, (string) ($year->year - 1)]);
                        foreach ($rows as $row) {
                            fputcsv($out, $row);
                        }
                        fclose($out);
                    }, "financial-statements-{$year->year}.csv", ['Content-Type' => 'text/csv']);
                }),
        ];
    }
}
