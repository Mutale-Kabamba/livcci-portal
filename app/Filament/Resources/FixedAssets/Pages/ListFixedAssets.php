<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Models\DepreciationRun;
use App\Models\FixedAsset;
use App\Services\Finance\FixedAssetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ListFixedAssets extends ListRecords
{
    protected static string $resource = FixedAssetResource::class;

    public function getSubheading(): ?string
    {
        $r = app(FixedAssetService::class)->reconcile();
        $text = 'Book value ZMW ' . number_format($r['register_nbv'], 2)
            . ' · depreciation run to ' . ($r['last_run'] ? Carbon::parse($r['last_run'])->format('d M Y') : 'never');
        if (abs($r['cost_difference']) >= 0.01 || abs($r['depreciation_difference']) >= 0.01) {
            $text .= ' · ⚠ register differs from the books: cost by ZMW ' . number_format($r['cost_difference'], 2)
                . ', depreciation by ZMW ' . number_format($r['depreciation_difference'], 2);
        }

        return $text;
    }

    public function getTabs(): array
    {
        $due = FixedAsset::insuranceDue()->count();

        return [
            'active' => Tab::make('In use')->modifyQueryUsing(fn (Builder $query) => $query->where('status', FixedAsset::ACTIVE)),
            'insurance' => Tab::make('Insurance due')->badge($due ?: null)->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->insuranceDue()),
            'gone' => Tab::make('Disposed')->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', FixedAsset::ACTIVE)),
            'all' => Tab::make('All'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('depreciate')->label('Run depreciation')->icon(Heroicon::OutlinedCalculator)->color('gray')
                ->modalDescription(function () {
                    $last = DepreciationRun::max('period_end');

                    return 'Charges depreciation on every asset in use up to the chosen month end, as one journal. '
                        . ($last ? 'Last run to ' . Carbon::parse($last)->format('d M Y') . '. ' : '')
                        . 'Run monthly or once at year end: any months missed are caught up.';
                })
                ->schema([DatePicker::make('period_end')->label('Up to the end of')->default(now()->subMonthNoOverflow()->endOfMonth())->required()->native(false)])
                ->action(function (array $data) {
                    try {
                        $run = app(FixedAssetService::class)->run($data['period_end'], auth()->user());
                        Notification::make()->success()->title('Depreciation of ZMW ' . number_format((float) $run->total, 2) . ' posted to ' . $run->period_end->format('d M Y'))->send();
                    } catch (ValidationException $e) {
                        Notification::make()->warning()->title(collect($e->errors())->flatten()->implode(' '))->send();
                    }
                }),
            ActionGroup::make([
                Action::make('pdf')->label('Asset register (PDF)')->icon(Heroicon::OutlinedPrinter)
                    ->action(function () {
                        $pdf = Pdf::loadView('pdfs.asset-register', [
                            'assets' => FixedAsset::with('costCentre')->active()->orderBy('category')->orderBy('tag')->get(),
                            'summary' => app(FixedAssetService::class)->reconcile(),
                        ])->setPaper('a4', 'landscape');

                        return response()->streamDownload(fn () => print($pdf->output()), 'asset-register-' . now()->format('Y-m-d') . '.pdf');
                    }),
                Action::make('csv')->label('Asset register (CSV)')->icon(Heroicon::OutlinedTableCells)
                    ->action(fn () => response()->streamDownload(function () {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Tag', 'Asset', 'Category', 'Serial no.', 'Location', 'Held by', 'Bought on', 'Cost', 'Accumulated depreciation', 'Book value', 'Method', 'Insurer', 'Policy', 'Insured value', 'Cover expires', 'Status', 'Disposed on', 'Proceeds']);
                        foreach (FixedAsset::orderBy('tag')->get() as $a) {
                            fputcsv($out, [$a->tag, $a->name, $a->categoryLabel(), $a->serial_number, $a->location, $a->custodian, $a->acquired_on?->toDateString(),
                                $a->cost, $a->accumulatedDepreciation(), $a->bookValue(), FixedAsset::METHODS[$a->method] ?? $a->method,
                                $a->insurer, $a->policy_number, $a->insured_value, $a->insurance_expires_on?->toDateString(),
                                FixedAsset::STATUSES[$a->status] ?? $a->status, $a->disposed_on?->toDateString(), $a->disposal_proceeds]);
                        }
                        fclose($out);
                    }, 'asset-register-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv'])),
            ])->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->button()->color('gray'),
            CreateAction::make()->label('Add asset'),
        ];
    }
}
