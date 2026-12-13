<?php

namespace App\Filament\Resources\ChamberEvents\Widgets;

use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventPrintCharge;
use App\Models\EventTicket;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Event dashboard header: seats, attendance and money by payment method. */
class EventStatsOverview extends StatsOverviewWidget
{
    public ?Model $record = null;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        /** @var ChamberEvent|null $event */
        $event = $this->record;
        if (! $event || ! $event->isChamber()) {
            return [];
        }

        $tickets = $event->tickets()->selectRaw('status, count(*) as n, sum(case when checked_in_at is not null then 1 else 0 end) as checked')
            ->groupBy('status')->get()->keyBy('status');
        $valid = (int) ($tickets[EventTicket::STATUS_VALID]->n ?? 0);
        $reserved = (int) ($tickets[EventTicket::STATUS_RESERVED]->n ?? 0);
        $waitlisted = (int) ($tickets[EventTicket::STATUS_WAITLISTED]->n ?? 0);
        $checked = (int) ($tickets[EventTicket::STATUS_VALID]->checked ?? 0);

        $stats = [
            Stat::make('Confirmed seats', number_format($valid) . ($event->capacity ? ' / ' . number_format($event->capacity) : ''))
                ->description(collect([
                    $reserved ? "{$reserved} awaiting payment" : null,
                    $waitlisted ? "{$waitlisted} waitlisted" : null,
                ])->filter()->join(' · ') ?: ($event->capacity ? $event->seatsLeft() . ' seats left' : 'No seat limit'))
                ->descriptionIcon(Heroicon::OutlinedTicket)
                ->color($reserved ? 'warning' : 'primary'),
            Stat::make('Checked in', number_format($checked))
                ->description($valid ? round($checked / $valid * 100) . '% of confirmed' : 'No confirmed seats yet')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
        ];

        if (Gate::allows('take_event_payments', $event)) {
            $byMethod = $event->orders()->where('status', EventOrder::STATUS_PAID)
                ->selectRaw('payment_method, sum(total) as amount')->groupBy('payment_method')->pluck('amount', 'payment_method');
            $prints = (float) EventPrintCharge::whereHas('ticket', fn ($q) => $q->where('chamber_event_id', $event->id))->sum('amount');
            $pending = (float) $event->orders()->where('status', EventOrder::STATUS_PENDING)->sum('total');

            $stats[] = Stat::make('Ticket revenue', 'K' . number_format((float) $byMethod->sum(), 2))
                ->description($byMethod->map(fn ($amt, $m) => (EventOrder::METHODS[$m] ?? $m) . ' K' . number_format((float) $amt, 0))->join(' · ') ?: 'No payments yet')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success');
            $stats[] = Stat::make('Outstanding', 'K' . number_format($pending, 2))
                ->description('Print fees collected: K' . number_format($prints, 2))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pending > 0 ? 'warning' : 'gray');
        }

        return $stats;
    }
}
