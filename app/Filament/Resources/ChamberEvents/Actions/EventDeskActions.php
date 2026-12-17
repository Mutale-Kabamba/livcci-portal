<?php

namespace App\Filament\Resources\ChamberEvents\Actions;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventPrintCharge;
use App\Models\EventTicket;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventPaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Front desk and event-manager actions, shared by the event dashboard and its tables.
 * Who may use them is decided per event by the gates in AppServiceProvider.
 */
class EventDeskActions
{
    public const PAYMENT_METHODS = [
        EventOrder::METHOD_CASH => 'Cash',
        EventOrder::METHOD_BANK => 'Bank deposit slip',
    ];

    /** Walk-in or phone booking taken at the office: create the tickets and take the money in one step. */
    public static function newBooking(callable $event): Action
    {
        return Action::make('newBooking')
            ->label('Front desk sale')
            ->icon(Heroicon::OutlinedTicket)
            ->color('primary')
            ->modalHeading('New booking at the front desk')
            ->modalDescription('Tickets, QR codes and the receipt are emailed to the buyer as soon as you save.')
            ->modalWidth('3xl')
            ->visible(fn (): bool => ($e = $event()) && $e->isChamber() && Gate::allows('take_event_payments', $e))
            ->schema(fn (): array => [
                Grid::make(3)->schema([
                    TextInput::make('buyer_name')->label('Buyer name')->required(),
                    TextInput::make('buyer_email')->label('Buyer email')->email()->required()->helperText('Tickets are sent here.'),
                    TextInput::make('buyer_phone')->label('Phone'),
                ]),
                Select::make('business_profile_id')
                    ->label('Member business')
                    ->helperText($event()->audience === ChamberEvent::AUDIENCE_PUBLIC ? 'Only for member tickets.' : 'Required: this event is for members.')
                    ->required($event()->audience !== ChamberEvent::AUDIENCE_PUBLIC)
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => BusinessProfile::where('is_active', true)
                        ->where('company_name', 'like', "%{$search}%")->orderBy('company_name')->limit(20)->pluck('company_name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => BusinessProfile::find($value)?->company_name),
                Repeater::make('attendees')
                    ->label('Attendees')
                    ->defaultItems(1)
                    ->minItems(1)
                    ->maxItems(20)
                    ->columns(3)
                    ->addActionLabel('Add attendee')
                    ->schema([
                        Select::make('ticket_type_id')
                            ->label('Ticket')
                            ->options(fn () => $event()->ticketTypes->mapWithKeys(fn ($t) => [$t->id => $t->name . ' · ' . $t->priceLabel()])->all())
                            ->default(fn () => $event()->ticketTypes->first()?->id)
                            ->required(),
                        TextInput::make('name')->label('Name on ticket')->required(),
                        TextInput::make('email')->label('Their email (optional)')->email(),
                    ]),
                Grid::make(3)->schema([
                    Select::make('method')->label('Paid by')->options(self::PAYMENT_METHODS)->default(EventOrder::METHOD_CASH)->required()->live(),
                    TextInput::make('reference')->label(fn (Get $get) => $get('method') === EventOrder::METHOD_BANK ? 'Deposit slip number' : 'Cash book / receipt ref'),
                    FileUpload::make('proof')->label('Deposit slip (photo)')->disk('local')->directory('event-proofs')->maxSize(5120)
                        ->acceptedFileTypes(['image/*', 'application/pdf'])
                        ->visible(fn (Get $get) => $get('method') === EventOrder::METHOD_BANK),
                ]),
                TextEntry::make('note')->hiddenLabel()->state('Free tickets need no payment; the method is ignored for them.')->color('gray'),
            ])
            ->action(function (array $data) use ($event): void {
                $e = $event();
                Gate::authorize('take_event_payments', $e);

                $lines = collect($data['attendees'])->groupBy('ticket_type_id')->map(fn ($group, $typeId) => [
                    'ticket_type_id' => (int) $typeId,
                    'attendees' => $group->map(fn ($a) => ['name' => $a['name'], 'email' => $a['email'] ?? null])->values()->all(),
                ])->values()->all();

                $business = filled($data['business_profile_id'] ?? null) ? BusinessProfile::find($data['business_profile_id']) : null;

                try {
                    $order = app(EventCheckoutService::class)->start(
                        event: $e,
                        buyer: ['name' => $data['buyer_name'], 'email' => $data['buyer_email'], 'phone' => $data['buyer_phone'] ?? null],
                        lines: $lines,
                        business: $business,
                        payWith: $data['method'],
                        atDesk: true,
                    );
                    if ($order->isPending()) {
                        $order = app(EventPaymentService::class)->recordOfficePayment($order, $data['method'], auth()->user(), $data['reference'] ?? null, $data['proof'] ?? null);
                    }
                } catch (ValidationException $ex) {
                    Notification::make()->title('Booking not saved')->body(collect($ex->errors())->flatten()->join(' '))->danger()->send();

                    return;
                }

                Notification::make()
                    ->title("Booking {$order->reference} confirmed")
                    ->body($order->tickets->count() . ' ticket(s) emailed to ' . $order->buyer_email . ($order->total > 0 ? ' with receipt ' . $order->receipt_number : '') . '.')
                    ->success()->send();
            });
    }

    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (EventOrder $record): bool => in_array($record->status, [EventOrder::STATUS_PENDING, EventOrder::STATUS_EXPIRED], true)
                && Gate::allows('take_event_payments', $record->event))
            ->modalHeading(fn (EventOrder $record) => 'Record payment for ' . $record->reference)
            ->modalDescription(fn (EventOrder $record) => 'Amount due: K' . number_format((float) $record->total, 2)
                . ($record->status === EventOrder::STATUS_EXPIRED ? '. This hold had expired: the seats are given back to this order if you record payment.' : '.'))
            ->schema([
                Select::make('method')->label('Paid by')->options(self::PAYMENT_METHODS)->default(EventOrder::METHOD_CASH)->required()->live(),
                TextInput::make('reference')->label(fn (Get $get) => $get('method') === EventOrder::METHOD_BANK ? 'Deposit slip number' : 'Cash book / receipt ref'),
                FileUpload::make('proof')->label('Deposit slip (photo)')->disk('local')->directory('event-proofs')->maxSize(5120)
                    ->acceptedFileTypes(['image/*', 'application/pdf'])
                    ->visible(fn (Get $get) => $get('method') === EventOrder::METHOD_BANK),
            ])
            ->action(function (EventOrder $record, array $data): void {
                Gate::authorize('take_event_payments', $record->event);

                if ($record->status === EventOrder::STATUS_EXPIRED) {
                    $left = $record->event->seatsLeft();
                    if ($left !== null && $left < $record->tickets()->count()) {
                        Notification::make()->title('Not enough seats left')->body("Only {$left} seat(s) are free. Create a new booking instead.")->danger()->send();

                        return;
                    }
                    $record->update(['status' => EventOrder::STATUS_PENDING]);
                }

                try {
                    $order = app(EventPaymentService::class)->recordOfficePayment($record, $data['method'], auth()->user(), $data['reference'] ?? null, $data['proof'] ?? null);
                } catch (ValidationException $ex) {
                    Notification::make()->title(collect($ex->errors())->flatten()->first())->danger()->send();

                    return;
                }

                Notification::make()->title('Payment recorded')->body("Receipt {$order->receipt_number}; tickets emailed to {$order->buyer_email}.")->success()->send();
            });
    }

    public static function resend(): Action
    {
        return Action::make('resend')
            ->label('Resend tickets')
            ->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->modalDescription(fn (EventOrder $record) => 'Email the tickets' . ($record->receipt_path ? ' and receipt' : '') . ' to ' . $record->buyer_email . ' again?')
            ->visible(fn (EventOrder $record): bool => $record->isSettled() && Gate::allows('take_event_payments', $record->event))
            ->action(function (EventOrder $record): void {
                app(EventPaymentService::class)->sendTickets($record);
                Notification::make()->title('Tickets sent')->success()->send();
            });
    }

    public static function openBuyerPage(): Action
    {
        return Action::make('buyerPage')
            ->label('Tickets & receipt')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->url(fn (EventOrder $record): string => URL::signedRoute('events.order', ['order' => $record->reference]))
            ->openUrlInNewTab();
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Cancel booking')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The tickets stop working and the seats are released (and offered to the waitlist). The buyer is emailed.')
            ->schema([Textarea::make('note')->label('Reason (kept on the booking)')->rows(2)])
            ->visible(fn (EventOrder $record): bool => in_array($record->status, [EventOrder::STATUS_PENDING, EventOrder::STATUS_FREE], true)
                && Gate::allows('take_event_payments', $record->event))
            ->action(function (EventOrder $record, array $data): void {
                app(EventPaymentService::class)->cancelOrder($record, auth()->user(), $data['note'] ?? null);
                Notification::make()->title("Booking {$record->reference} cancelled")->success()->send();
            });
    }

    public static function refund(): Action
    {
        return Action::make('refund')
            ->label('Refund & cancel')
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('danger')
            ->modalDescription(fn (EventOrder $record) => 'Record that K' . number_format((float) $record->total, 2) . ' was returned to ' . $record->buyer_name
                . '. The money itself is paid back outside the portal. All tickets on this booking stop working.')
            ->schema([
                Select::make('refund_method')->label('Refunded by')->options(EventOrder::REFUND_METHODS)->required(),
                Textarea::make('refund_note')->label('Note (reason, reference)')->required()->rows(2),
            ])
            ->visible(fn (EventOrder $record): bool => $record->status === EventOrder::STATUS_PAID && self::canRefund($record->event))
            ->action(function (EventOrder $record, array $data): void {
                app(EventPaymentService::class)->refund($record, $data['refund_method'], $data['refund_note'], auth()->user());
                Notification::make()->title('Refund recorded')->success()->send();
            });
    }

    /** Refunds: event managers and finance, not the front desk. */
    public static function canRefund(ChamberEvent $event): bool
    {
        $user = auth()->user();

        return Gate::allows('manage_event', $event) || ($user?->is_admin && $user->hasAnyRole(\App\Models\User::FINANCE_ROLES));
    }

    // ── Ticket actions ───────────────────────────────────────

    public static function checkIn(): Action
    {
        return Action::make('checkIn')
            ->label('Check in')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (EventTicket $record): bool => $record->isValid() && ! $record->checked_in_at && Gate::allows('check_in_event', $record->event))
            ->action(function (EventTicket $record): void {
                $r = app(EventPaymentService::class)->checkIn($record->code, $record->event, auth()->user());
                Notification::make()->title($r['message'])->{$r['ok'] ? 'success' : 'warning'}()->send();
            });
    }

    public static function undoCheckIn(): Action
    {
        return Action::make('undoCheckIn')
            ->label('Undo check-in')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (EventTicket $record): bool => $record->checked_in_at !== null && Gate::allows('take_event_payments', $record->event))
            ->action(fn (EventTicket $record) => app(EventPaymentService::class)->undoCheckIn($record));
    }

    public static function transfer(): Action
    {
        return Action::make('transfer')
            ->label('Transfer')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->modalDescription('Give this seat to someone else. A new code is issued and the old QR code stops working.')
            ->schema([
                TextInput::make('name')->label('New attendee')->required(),
                TextInput::make('email')->email()->helperText('Their new ticket is emailed here (or to the buyer).'),
                TextInput::make('phone'),
            ])
            ->visible(fn (EventTicket $record): bool => $record->isValid() && ! $record->checked_in_at && Gate::allows('take_event_payments', $record->event))
            ->action(function (EventTicket $record, array $data): void {
                $t = app(EventPaymentService::class)->transfer($record, $data['name'], $data['email'] ?? null, $data['phone'] ?? null);
                Notification::make()->title("Ticket now belongs to {$t->attendee_name}")->body("New code {$t->code}")->success()->send();
            });
    }

    public static function printTicket(): Action
    {
        return Action::make('print')
            ->label('Print ticket')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->modalHeading('Print ticket')
            ->modalDescription(fn (EventTicket $record) => 'Print fee: K' . number_format($record->event->effectivePrintFee(), 2) . '. Record how it was paid, then the ticket opens for printing.')
            ->schema([
                Select::make('method')->label('Print fee')->options(EventPrintCharge::METHODS)->default('cash')->required(),
            ])
            ->visible(fn (EventTicket $record): bool => $record->isValid() && Gate::allows('take_event_payments', $record->event))
            ->action(function (EventTicket $record, array $data, $livewire): void {
                app(EventPaymentService::class)->chargePrint($record, $data['method'], auth()->user());
                $livewire->js('window.open(' . json_encode(route('events.admin.ticket-pdf', $record)) . ', "_blank")');
                Notification::make()->title('Print fee recorded')->success()->send();
            });
    }

    public static function cancelTicket(): Action
    {
        return Action::make('cancelTicket')
            ->label('Cancel ticket')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Only this seat is cancelled; the rest of the booking stays valid. Note any refund below.')
            ->schema([Textarea::make('note')->label('Note (e.g. refund details)')->rows(2)])
            ->visible(fn (EventTicket $record): bool => in_array($record->status, [EventTicket::STATUS_VALID, EventTicket::STATUS_WAITLISTED], true)
                && self::canRefund($record->event))
            ->action(function (EventTicket $record, array $data): void {
                app(EventPaymentService::class)->cancelTicket($record, auth()->user(), $data['note'] ?? null);
                Notification::make()->title('Ticket cancelled')->success()->send();
            });
    }

    public static function admitFromWaitlist(): Action
    {
        return Action::make('admit')
            ->label('Give a seat')
            ->icon(Heroicon::OutlinedArrowUpCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Move this person off the waitlist now (even if the event is full) and email their ticket.')
            ->visible(fn (EventTicket $record): bool => $record->status === EventTicket::STATUS_WAITLISTED && Gate::allows('manage_event', $record->event))
            ->action(function (EventTicket $record): void {
                $record->update(['status' => EventTicket::STATUS_VALID]);
                $order = $record->order()->with(['event', 'tickets.ticketType'])->first();
                \Illuminate\Support\Facades\Mail::to($record->attendee_email ?: $order->buyer_email)
                    ->send(new \App\Mail\EventTicketMail($order, $record->fresh(), promoted: true));
                Notification::make()->title("{$record->attendee_name} now has a seat")->success()->send();
            });
    }
}
