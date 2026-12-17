<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Models\BankAccount;
use App\Models\FixedAsset;
use App\Services\Finance\FixedAssetService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class ViewFixedAsset extends ViewRecord
{
    protected static string $resource = FixedAssetResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->tag . ' · ' . $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dispose')->label('Sell or write off')->icon(Heroicon::OutlinedArchiveBoxXMark)->color('danger')
                ->visible(fn () => $this->getRecord()->status === FixedAsset::ACTIVE)
                ->modalDescription('Depreciation is brought up to the disposal date, the asset leaves the register, and any difference from its book value is posted as a gain or loss.')
                ->schema([
                    DatePicker::make('on')->label('Date')->default(now())->required()->native(false),
                    TextInput::make('proceeds')->label('Sale proceeds (ZMW)')->numeric()->minValue(0)->default(0)->live()
                        ->helperText('Leave at 0 for an asset that was lost, stolen or scrapped.'),
                    Select::make('bank_account_id')->label('Proceeds paid into')
                        ->options(fn () => BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($b) => [$b->id => $b->label()]))
                        ->visible(fn (Get $get) => (float) $get('proceeds') > 0)->required(fn (Get $get) => (float) $get('proceeds') > 0),
                    TextInput::make('reason')->required()->placeholder('e.g. Sold at Board-approved auction; stolen, police report ref.'),
                ])
                ->action(function (array $data) {
                    try {
                        $asset = app(FixedAssetService::class)->dispose($this->getRecord(), $data['on'], (float) ($data['proceeds'] ?? 0),
                            ! empty($data['bank_account_id']) ? BankAccount::find($data['bank_account_id']) : null, $data['reason'], auth()->user());
                        Notification::make()->success()->title($asset->tag . ' taken off the register')->send();
                        $this->redirect(FixedAssetResource::getUrl('view', ['record' => $asset]));
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
                    }
                }),
            EditAction::make()->visible(fn () => $this->getRecord()->status === FixedAsset::ACTIVE),
        ];
    }
}
