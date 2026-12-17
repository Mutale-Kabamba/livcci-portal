<?php

namespace App\Filament\Pages;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\Account;
use App\Models\FinancialYear;
use App\Services\Finance\TrialBalanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

class TrialBalance extends Page
{
    protected string $view = 'filament.admin.finance.trial-balance';

    protected static ?string $slug = 'finance/trial-balance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 11;

    protected static ?string $title = 'Trial balance';

    #[Url]
    public ?int $year = null;

    #[Url(as: 'as_at')]
    public ?string $asAt = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function mount(): void
    {
        $this->year ??= now()->year;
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

    public function getReport(): array
    {
        return app(TrialBalanceService::class)->build($this->getFinancialYear(), $this->asAt ? \Illuminate\Support\Carbon::parse($this->asAt) : null);
    }

    public function ledgerUrl(Account $account): string
    {
        return JournalEntryResource::getUrl('index', ['filters' => ['account' => ['value' => $account->id]]]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->action(function () {
                    $report = $this->getReport();
                    $pdf = Pdf::loadView('pdfs.trial-balance', ['report' => $report, 'fy' => $this->getFinancialYear()])->setPaper('a4');

                    return response()->streamDownload(fn () => print($pdf->output()), 'trial-balance-' . $report['as_at']->format('Y-m-d') . '.pdf');
                }),
            Action::make('csv')->label('CSV')->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->action(function () {
                    $report = $this->getReport();

                    return response()->streamDownload(function () use ($report) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Code', 'Account', 'Type', 'Debit', 'Credit']);
                        foreach ($report['rows'] as $row) {
                            fputcsv($out, [$row['account']?->code, $row['account']?->name ?? $row['label'], $row['type'], $row['debit'] ?: '', $row['credit'] ?: '']);
                        }
                        fputcsv($out, ['', 'Total', '', $report['debit'], $report['credit']]);
                        fclose($out);
                    }, 'trial-balance-' . $report['as_at']->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
                }),
        ];
    }
}
