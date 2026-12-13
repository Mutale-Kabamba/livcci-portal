<?php

namespace App\Filament\Resources\ChamberEvents\RelationManagers;

use App\Filament\Resources\ChamberEvents\Actions\EventDeskActions;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Bookings and payments: who paid, how, and what is still owed. */
class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Bookings & payments';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBanknotes;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof ChamberEvent && $ownerRecord->isChamber() && Gate::allows('take_event_payments', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['business', 'receiver'])->withCount('tickets'))
            ->defaultSort('created_at', 'desc')
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference')->fontFamily('mono')->searchable()->copyable()
                    ->description(fn (EventOrder $r) => $r->created_at->timezone(ChamberEvent::TZ)->format('j M, H:i')),
                TextColumn::make('buyer_name')->label('Booked by')->searchable(['buyer_name', 'buyer_email'])
                    ->description(fn (EventOrder $r) => $r->business?->company_name ?? $r->buyer_email),
                TextColumn::make('tickets_count')->label('Seats')->alignCenter(),
                TextColumn::make('total')->sortable()
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'K' . number_format((float) $state, 2) : 'Free'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => EventOrder::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        EventOrder::STATUS_PAID, EventOrder::STATUS_FREE => 'success',
                        EventOrder::STATUS_PENDING => 'warning',
                        EventOrder::STATUS_REFUNDED, EventOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (EventOrder $r) => $r->isPending() && $r->expires_at ? 'held until ' . $r->expires_at->timezone(ChamberEvent::TZ)->format('j M H:i') : null),
                TextColumn::make('payment_method')->label('Method')
                    ->formatStateUsing(fn (?string $state) => EventOrder::METHODS[$state] ?? $state)
                    ->description(fn (EventOrder $r) => $r->receiver ? 'by ' . $r->receiver->name : null),
                TextColumn::make('receipt_number')->label('Receipt')->fontFamily('mono')->placeholder('—')->toggleable(),
                TextColumn::make('paid_at')->label('Paid')->dateTime('j M Y, H:i', ChamberEvent::TZ)->sortable()->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(EventOrder::STATUSES),
                SelectFilter::make('payment_method')->label('Method')->options(EventOrder::METHODS),
            ])
            ->headerActions([
                EventDeskActions::newBooking(fn () => $this->getOwnerRecord()->load('ticketTypes')),
            ])
            ->recordActions([
                EventDeskActions::recordPayment(),
                ActionGroup::make([
                    EventDeskActions::openBuyerPage(),
                    EventDeskActions::resend(),
                    EventDeskActions::cancel(),
                    EventDeskActions::refund(),
                ]),
            ])
            ->emptyStateHeading('No bookings yet')
            ->emptyStateDescription('Bookings made online or at the front desk appear here.');
    }
}
