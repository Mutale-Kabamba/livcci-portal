<?php

namespace App\Filament\Resources\ChamberEvents\Pages;

use App\Filament\Resources\ChamberEvents\Actions\EventDeskActions;
use App\Filament\Resources\ChamberEvents\ChamberEventResource;
use App\Filament\Resources\ChamberEvents\Widgets\EventStatsOverview;
use App\Models\ChamberEvent;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** For chamber events this is the event dashboard: stats, bookings, attendees and the event team. */
class ViewChamberEvent extends ViewRecord
{
    protected static string $resource = ChamberEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EventDeskActions::newBooking(fn () => $this->getRecord()->load('ticketTypes')),
            Action::make('checkIn')
                ->label('Check-in screen')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('success')
                ->visible(fn () => $this->getRecord()->isChamber() && Gate::allows('check_in_event', $this->getRecord()))
                ->url(fn () => ChamberEventResource::getUrl('check-in', ['record' => $this->getRecord()])),
            Action::make('viewOnSite')
                ->label('View on site')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->url(fn () => $this->getRecord()->publicUrl())
                ->openUrlInNewTab(),
            EditAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return $this->getRecord() instanceof ChamberEvent && $this->getRecord()->isChamber() ? [EventStatsOverview::class] : [];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 4;
    }
}
