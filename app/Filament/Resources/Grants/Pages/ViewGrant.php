<?php

namespace App\Filament\Resources\Grants\Pages;

use App\Filament\Resources\Grants\GrantResource;
use App\Models\BankAccount;
use App\Services\Finance\GrantService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class ViewGrant extends ViewRecord
{
    protected static string $resource = GrantResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->title;
    }

    private function reload(): void
    {
        $this->redirect(GrantResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('funds')->label('Record funds received')->icon(Heroicon::OutlinedBanknotes)->color('success')
                ->visible(fn () => in_array($this->getRecord()->status, ['awarded', 'active'], true))
                ->schema([
                    TextInput::make('amount')->numeric()->minValue(0.01)->required(),
                    DatePicker::make('on')->label('Received on')->default(now())->required()->native(false),
                    Select::make('bank_account_id')->label('Into')->required()
                        ->options(fn () => BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($b) => [$b->id => $b->label()]))
                        ->default(fn () => BankAccount::where('is_active', true)->where('kind', 'bank')->value('id')),
                    TextInput::make('reference')->label('Transfer reference'),
                ])
                ->action(function (array $data) {
                    try {
                        app(GrantService::class)->recordFunds($this->getRecord(), $data['on'], (float) $data['amount'], BankAccount::findOrFail($data['bank_account_id']), $data['reference'] ?? null, auth()->user());
                        Notification::make()->success()->title('Funds recorded')->send();
                        $this->reload();
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
                    }
                }),
            Action::make('recognise')->label('Update grant books')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => in_array($this->getRecord()->status, ['active', 'closed'], true))
                ->modalDescription('Charges the indirect admin fee on direct costs so far and, for restricted funds, moves the amount spent from restricted funds to income. Run it before each donor report or month end.')
                ->schema([DatePicker::make('on')->label('Post on')->default(now())->required()->native(false)])
                ->action(function (array $data) {
                    $r = app(GrantService::class)->recognise($this->getRecord(), $data['on'], auth()->user());
                    Notification::make()->success()->title('Admin fee ZMW ' . number_format($r['admin_fee'], 2) . ' · income recognised ZMW ' . number_format($r['recognised'], 2))->send();
                    $this->reload();
                }),
            Action::make('report')->label('Donor report (PDF)')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->action(function () {
                    $grant = $this->getRecord()->load('costCentre');
                    $service = app(GrantService::class);
                    $pdf = Pdf::loadView('pdfs.grant-report', ['grant' => $grant, 'summary' => $service->summary($grant), 'rows' => $service->budgetReport($grant)])->setPaper('a4');

                    return response()->streamDownload(fn () => print($pdf->output()), 'grant-report-' . $grant->id . '.pdf');
                }),
            EditAction::make(),
        ];
    }
}
