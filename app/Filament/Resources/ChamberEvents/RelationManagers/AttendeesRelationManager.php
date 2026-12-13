<?php

namespace App\Filament\Resources\ChamberEvents\RelationManagers;

use App\Filament\Resources\ChamberEvents\Actions\EventDeskActions;
use App\Models\ChamberEvent;
use App\Models\EventTicket;
use App\Services\Events\EventPaymentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** One row per seat: the attendance list, check-in, transfers and printing. */
class AttendeesRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    protected static ?string $title = 'Attendees';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof ChamberEvent && $ownerRecord->isChamber() && Gate::allows('check_in_event', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['order.business', 'ticketType', 'event'])->withCount('printCharges'))
            ->defaultSort('attendee_name')
            ->recordTitleAttribute('attendee_name')
            ->columns([
                TextColumn::make('attendee_name')->label('Attendee')->searchable(['attendee_name', 'attendee_email', 'code'])->sortable()->weight('semibold')
                    ->description(fn (EventTicket $r) => $r->order->business?->company_name ?? $r->attendee_email),
                TextColumn::make('code')->fontFamily('mono')->copyable(),
                TextColumn::make('ticketType.name')->label('Ticket'),
                TextColumn::make('order.reference')->label('Booking')->fontFamily('mono')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => EventTicket::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        EventTicket::STATUS_VALID => 'success',
                        EventTicket::STATUS_RESERVED, EventTicket::STATUS_WAITLISTED => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('checked_in_at')->label('Checked in')->dateTime('H:i, j M', ChamberEvent::TZ)->placeholder('—')->sortable(),
                TextColumn::make('print_charges_count')->label('Printed')->alignCenter()->formatStateUsing(fn ($state) => $state ? $state . '×' : '—')->toggleable(),
                TextColumn::make('transferred_from')->label('Transferred from')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(EventTicket::STATUSES)->default(EventTicket::STATUS_VALID),
                TernaryFilter::make('checked_in_at')->label('Checked in')->nullable(),
                SelectFilter::make('event_ticket_type_id')->label('Ticket')
                    ->options(fn () => $this->getOwnerRecord()->ticketTypes()->pluck('name', 'id')->all()),
            ])
            ->headerActions([
                Action::make('checkInScreen')
                    ->label('Check-in screen')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->color('success')
                    ->url(fn () => \App\Filament\Resources\ChamberEvents\ChamberEventResource::getUrl('check-in', ['record' => $this->getOwnerRecord()])),
                Action::make('export')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn () => $this->exportCsv()),
            ])
            ->recordActions([
                EventDeskActions::checkIn(),
                ActionGroup::make([
                    EventDeskActions::printTicket(),
                    EventDeskActions::transfer(),
                    EventDeskActions::admitFromWaitlist(),
                    EventDeskActions::undoCheckIn(),
                    EventDeskActions::cancelTicket(),
                ]),
            ])
            ->toolbarActions([
                BulkAction::make('bulkCheckIn')
                    ->label('Check in selected')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->visible(fn () => Gate::allows('check_in_event', $this->getOwnerRecord()))
                    ->action(function (Collection $records): void {
                        $svc = app(EventPaymentService::class);
                        $records->each(fn (EventTicket $t) => $svc->checkIn($t->code, $this->getOwnerRecord(), auth()->user()));
                    }),
            ])
            ->emptyStateHeading('No attendees yet');
    }

    private function exportCsv(): StreamedResponse
    {
        $event = $this->getOwnerRecord();
        $tickets = $event->tickets()->with(['order.business', 'ticketType'])->orderBy('attendee_name')->get();

        return response()->streamDownload(function () use ($tickets) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Attendee', 'Email', 'Phone', 'Ticket', 'Price', 'Code', 'Status', 'Checked in', 'Booking', 'Booked by', 'Business', 'Payment', 'Order status']);
            foreach ($tickets as $t) {
                fputcsv($out, [
                    $t->attendee_name, $t->attendee_email, $t->attendee_phone, $t->ticketType?->name, number_format((float) $t->price, 2),
                    $t->code, $t->statusLabel(), $t->checked_in_at?->timezone(ChamberEvent::TZ)->format('Y-m-d H:i'),
                    $t->order->reference, $t->order->buyer_name, $t->order->business?->company_name, $t->order->methodLabel(), $t->order->statusLabel(),
                ]);
            }
            fclose($out);
        }, 'attendees-' . $event->slug . '.csv', ['Content-Type' => 'text/csv']);
    }
}
