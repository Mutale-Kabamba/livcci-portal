<?php

namespace App\Filament\Resources\BusinessPayments\Pages;

use App\Filament\Resources\BusinessPayments\BusinessPaymentResource;
use App\Models\BusinessProfile;
use App\Services\LencoReconciliationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListBusinessPayments extends ListRecords
{
    protected static string $resource = BusinessPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordLenco')
                ->label('Record Lenco payment')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->modalHeading('Record a Lenco payment by reference')
                ->modalDescription('For an online payment that does not appear here. Copy the reference from the Lenco dashboard or the member\'s receipt; Lenco must confirm it before it is recorded.')
                ->modalSubmitActionLabel('Check and record')
                ->schema([
                    Select::make('profile_id')
                        ->label('Business')
                        ->options(fn (): array => BusinessProfile::orderBy('company_name')->pluck('company_name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('reference')
                        ->label('Lenco reference')
                        ->placeholder('e.g. LivCCI-4-20261211083012-AB12')
                        ->required()
                        ->maxLength(120),
                ])
                ->action(function (array $data, LencoReconciliationService $reconciler, Action $action): void {
                    $outcome = $reconciler->recordByReference(BusinessProfile::findOrFail($data['profile_id']), (string) $data['reference']);

                    Notification::make()
                        ->title($outcome['ok'] ? 'Payment recorded' : 'Not recorded')
                        ->body($outcome['message'])
                        ->{$outcome['ok'] ? 'success' : 'danger'}()
                        ->send();

                    if (! $outcome['ok']) {
                        $action->halt();
                    }
                }),
            CreateAction::make()->label('Record manual payment'),
        ];
    }
}
