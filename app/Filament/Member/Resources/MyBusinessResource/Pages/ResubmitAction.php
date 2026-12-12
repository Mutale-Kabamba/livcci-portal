<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Models\BusinessProfile;
use App\Services\BusinessVerificationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Member resubmits their business details after the Secretariat requested changes. */
class ResubmitAction
{
    public static function make(): Action
    {
        return Action::make('resubmit')
            ->label('Resubmit for review')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->visible(fn (BusinessProfile $record): bool => $record->verification_status === BusinessProfile::VERIFICATION_CHANGES)
            ->requiresConfirmation()
            ->modalHeading('Resubmit for review')
            ->modalDescription('Have you made all the requested changes and uploaded any missing documents? The Secretariat will review your business again.')
            ->modalSubmitActionLabel('Resubmit')
            ->action(function (BusinessProfile $record, BusinessVerificationService $service, $livewire): void {
                $service->resubmit($record);
                Notification::make()->title('Resubmitted. We will let you know once it has been reviewed.')->success()->send();
                $livewire->redirect(\App\Filament\Member\Resources\MyBusinessResource::getUrl('view', ['record' => $record]));
            });
    }
}
