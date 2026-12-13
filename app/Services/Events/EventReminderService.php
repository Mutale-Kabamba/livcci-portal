<?php

namespace App\Services\Events;

use App\Mail\EventReminderMail;
use App\Models\ChamberEvent;
use App\Models\EventInterest;
use App\Models\EventOrder;
use App\Models\EventTicket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Day-before reminders: ticket holders of chamber events, and people interested in partner events. */
class EventReminderService
{
    public function sendDayBefore(): int
    {
        $tomorrow = now()->timezone(ChamberEvent::TZ)->addDay()->toDateString();
        $sent = 0;

        ChamberEvent::events()->whereDate('event_date', $tomorrow)->with('sessions')->each(function (ChamberEvent $event) use (&$sent) {
            // Once per event, even if the schedule runs twice.
            if (! Cache::add('event-reminders-sent:' . $event->id, true, now()->addDays(3))) {
                return;
            }

            if ($event->isChamber()) {
                $event->orders()
                    ->whereIn('status', [EventOrder::STATUS_PAID, EventOrder::STATUS_FREE])
                    ->whereHas('tickets', fn ($q) => $q->where('status', EventTicket::STATUS_VALID))
                    ->each(function (EventOrder $order) use ($event, &$sent) {
                        $sent += $this->send($order->buyer_email, new EventReminderMail($event, $order->buyer_name, $order));
                    });
            }

            $event->interests()->whereNull('reminded_at')->each(function (EventInterest $interest) use ($event, &$sent) {
                $sent += $this->send($interest->email, new EventReminderMail($event, $interest->name));
                $interest->update(['reminded_at' => now()]);
            });
        });

        return $sent;
    }

    private function send(string $to, EventReminderMail $mail): int
    {
        try {
            Mail::to($to)->send($mail);

            return 1;
        } catch (\Throwable $e) {
            Log::warning('Event reminder failed', ['to' => $to, 'error' => $e->getMessage()]);

            return 0;
        }
    }
}
