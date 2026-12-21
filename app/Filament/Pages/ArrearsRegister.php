<?php

namespace App\Filament\Pages;

use App\Models\BusinessProfile;
use App\Services\Finance\ArrearsService;
use Barryvdh\DomPDF\Facade\Pdf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use UnitEnum;

/** Subscription arrears register: who owes, for which years, and what it means for their rights. */
class ArrearsRegister extends Page
{
    protected string $view = 'filament.admin.finance.arrears';

    protected static ?string $slug = 'finance/arrears-register';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Registers';

    protected static ?int $navigationSort = 60;

    protected static ?string $title = 'Subscription arrears register';

    protected static ?string $navigationLabel = 'Arrears register';

    #[Url]
    public ?string $standing = null;

    #[Url]
    public bool $applicants = false;

    #[Url]
    public ?string $search = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function filters(): array
    {
        return ['standing' => $this->standing ?: null, 'include_applicants' => $this->applicants, 'search' => $this->search ?: null];
    }

    public function getRows(): array
    {
        return app(ArrearsService::class)->rows($this->filters());
    }

    public function clearFilters(): void
    {
        $this->standing = null;
        $this->search = null;
    }

    /** Members and amount per standing, ignoring the standing filter (for the filter chips). */
    public function getStandingCounts(): array
    {
        $rows = app(ArrearsService::class)->rows(['standing' => null] + $this->filters());

        return collect($rows)->groupBy('standing')
            ->map(fn ($group) => ['members' => $group->count(), 'amount' => round($group->sum('total'), 2)])
            ->all() + ['_all' => ['members' => count($rows), 'amount' => round(collect($rows)->sum('total'), 2)]];
    }

    public static function standingOptions(): array
    {
        return collect(BusinessProfile::STANDINGS)->except([BusinessProfile::STANDING_HONORARY, BusinessProfile::STANDING_GOOD])->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->action(function () {
                    $service = app(ArrearsService::class);
                    $rows = $service->rows($this->filters());
                    $pdf = Pdf::loadView('pdfs.arrears-register', ['rows' => $rows, 'years' => $service->years($rows), 'summary' => $service->summary($rows)])
                        ->setPaper('a4', 'landscape');

                    return response()->streamDownload(fn () => print($pdf->output()), 'arrears-register-' . now()->format('Y-m-d') . '.pdf');
                }),
            Action::make('csv')->label('CSV')->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->action(function () {
                    $service = app(ArrearsService::class);
                    $rows = $service->rows($this->filters());
                    $years = $service->years($rows);

                    return response()->streamDownload(function () use ($rows, $years) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, array_merge(['Member', 'Category', 'Standing', 'Email', 'Phone'], $years, ['Total', 'Oldest year', 'Days overdue', 'Vote lost', 'Payment plan to', 'Reinstate by', 'Last paid']));
                        foreach ($rows as $r) {
                            fputcsv($out, array_merge(
                                [$r['profile']->company_name, $r['tier'], $r['standing_label'], $r['profile']->contact_email, $r['profile']->phone],
                                array_map(fn ($y) => $r['years'][$y] ?? '', $years),
                                [$r['total'], $r['oldest_year'], $r['days_overdue'], $r['vote_lapsed'] ? 'Yes' : 'No',
                                    $r['payment_plan_until']?->toDateString(), $r['reinstatement_deadline']?->toDateString(), $r['last_paid']?->toDateString()],
                            ));
                        }
                        fclose($out);
                    }, 'arrears-register-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
                }),
        ];
    }

    public function writeOffAction(): Action
    {
        return Action::make('writeOff')->label('Write off arrears')->color('danger')->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Write off arrears: ' . BusinessProfile::find($arguments['profile'] ?? null)?->company_name)
            ->modalDescription('For a member terminated for non-payment whose 90-day reinstatement window has passed. The arrears are charged to bad debts and the member no longer appears on this register.')
            ->schema([
                TextInput::make('resolution')->label('Board resolution reference')->required(),
                DatePicker::make('on')->label('Date')->default(now())->required()->native(false),
            ])
            ->action(function (array $data, array $arguments) {
                try {
                    $amount = app(ArrearsService::class)->writeOff(BusinessProfile::findOrFail($arguments['profile']), $data['resolution'], $data['on'], auth()->user());
                    Notification::make()->success()->title('ZMW ' . number_format($amount, 2) . ' written off')->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
                }
            });
    }
}
