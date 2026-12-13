<?php

namespace App\Filament\Member\Pages;

use App\Http\Controllers\EventController;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

/** Event bookings made by this member, sent to their email, or made for their businesses. */
class MyTickets extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.member.pages.my-tickets';

    protected static ?string $slug = 'my-tickets';

    protected static ?string $navigationLabel = 'My Event Tickets';

    protected static ?string $title = 'My Event Tickets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => EventController::ownedBy(auth()->user())->with(['event', 'business'])->withCount('tickets'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('event.title')->label('Event')->weight('semibold')->wrap()
                    ->description(fn (EventOrder $r) => $r->event?->whenLabel()),
                TextColumn::make('tickets_count')->label('Tickets')->alignCenter(),
                TextColumn::make('business.company_name')->label('For')->placeholder('Personal'),
                TextColumn::make('total')->formatStateUsing(fn ($state) => (float) $state > 0 ? 'K' . number_format((float) $state, 2) : 'Free'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => EventOrder::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        EventOrder::STATUS_PAID, EventOrder::STATUS_FREE => 'success',
                        EventOrder::STATUS_PENDING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('reference')->fontFamily('mono')->size('xs')->color('gray'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(fn (EventOrder $r) => $r->isPending() && $r->payment_method === EventOrder::METHOD_LENCO ? 'Pay now' : 'Open tickets')
                    ->button()
                    ->icon(Heroicon::OutlinedQrCode)
                    ->url(fn (EventOrder $r) => route('events.member.order', $r->reference))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading('No event tickets yet')
            ->emptyStateDescription('Tickets you book on the website appear here.')
            ->emptyStateActions([
                Action::make('browse')->label('Browse events')->url(route('events.index'))->openUrlInNewTab(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $upcoming = EventController::ownedBy($user)
            ->whereIn('status', [EventOrder::STATUS_PAID, EventOrder::STATUS_FREE])
            ->whereHas('event', fn ($q) => $q->upcoming())
            ->count();

        return $upcoming ? (string) $upcoming : null;
    }
}
