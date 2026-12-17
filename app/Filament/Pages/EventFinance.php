<?php

namespace App\Filament\Pages;

use App\Models\ChamberEvent;
use App\Services\Finance\RevenueReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

/** Financial statement of one event (EXPO, Boat Cruise, Gala Dinner, ...): budget against actual. */
class EventFinance extends Page
{
    protected string $view = 'filament.admin.finance.event-finance';

    protected static ?string $slug = 'finance/event-pnl';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 45;

    protected static ?string $title = 'Event P&L';

    #[Url]
    public ?int $event = null;

    public static function canAccess(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function getEvents()
    {
        return ChamberEvent::events()->orderByDesc('event_date')->limit(200)->get(['id', 'title', 'event_date']);
    }

    public function getEvent(): ?ChamberEvent
    {
        return $this->event ? ChamberEvent::find($this->event) : null;
    }

    public function getReport(): ?array
    {
        $event = $this->getEvent();

        return $event ? app(RevenueReportService::class)->eventPnl($event) : null;
    }
}
