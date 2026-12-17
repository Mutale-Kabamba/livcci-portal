<?php

namespace App\Services\Events;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventTicket;
use App\Models\EventTicketType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a registration into an order with one ticket per attendee.
 * Free orders are confirmed (and emailed) at once; paid orders hold their seats while they wait for
 * payment: 30 minutes for online checkout, 48 hours (setting) for "pay at the office".
 */
class EventCheckoutService
{
    public const ONLINE_HOLD_MINUTES = 30;
    public const DEFAULT_OFFICE_HOLD_HOURS = 48;

    public function __construct(
        private EventEligibility $eligibility,
        private EventPaymentService $payments,
    ) {}

    /**
     * @param  array{name: string, email: string, phone?: ?string}  $buyer
     * @param  array<int, array{ticket_type_id: int, attendees: array<int, array{name: string, email?: ?string, phone?: ?string}>}>  $lines
     * @param  string|null  $payWith  lenco | office | cash | bank_deposit (null for free orders)
     * @param  bool  $atDesk  front-desk sale: staff take the money now, so skip the online-only rules
     */
    public function start(
        ChamberEvent $event,
        array $buyer,
        array $lines,
        ?User $user = null,
        ?BusinessProfile $business = null,
        ?string $payWith = null,
        bool $atDesk = false,
    ): EventOrder {
        $order = DB::transaction(function () use ($event, $buyer, $lines, $user, $business, $payWith, $atDesk) {
            // Serialise bookings for this event so two buyers can't take the last seat.
            $event = ChamberEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! $event->isChamber()) {
                $this->fail('This event does not take registrations here.');
            }
            if (! $atDesk && ! $event->isRsvpOpen()) {
                $this->fail($event->rsvpClosedReason() ?? 'Registration is closed.');
            }
            if ($atDesk && $event->hasEnded()) {
                $this->fail('This event has ended.');
            }

            $types = $event->ticketTypes()->get()->keyBy('id');
            $seats = [];
            $restrictedSeats = 0;

            foreach ($lines as $i => $line) {
                $type = $types->get((int) ($line['ticket_type_id'] ?? 0));
                if (! $type) {
                    $this->fail('Choose a ticket type.', "lines.$i.ticket_type_id");
                }

                $attendees = array_values(array_filter($line['attendees'] ?? [], fn ($a) => filled($a['name'] ?? null)));
                if ($attendees === []) {
                    continue;
                }

                if (! $atDesk && ! $type->onSale()) {
                    $this->fail("{$type->name} tickets are not on sale right now.", "lines.$i.ticket_type_id");
                }
                // At the desk staff book on a member's behalf, so the business owner's eligibility is checked.
                $holder = $atDesk ? $business?->user : $user;
                if ($reason = $this->eligibility->typeReason($type, $event, $holder, $business)) {
                    $this->fail($atDesk && ! $business ? 'Choose the member business this booking is for.' : $reason, "lines.$i.ticket_type_id");
                }
                if (($left = $type->left()) !== null && count($attendees) > $left) {
                    $this->fail($left === 0 ? "{$type->name} tickets are sold out." : "Only {$left} {$type->name} ticket(s) left.", "lines.$i.ticket_type_id");
                }

                if ($type->audience_restriction !== null || ! empty($type->eligible_tier_ids) || $event->audience !== ChamberEvent::AUDIENCE_PUBLIC) {
                    $restrictedSeats += count($attendees);
                }

                foreach ($attendees as $a) {
                    $seats[] = ['type' => $type, 'attendee' => $a];
                }
            }

            if ($seats === []) {
                $this->fail('Add at least one attendee.', 'lines');
            }

            $this->checkBusinessLimit($event, $business, $restrictedSeats);

            $total = round(collect($seats)->sum(fn ($s) => (float) $s['type']->price), 2);
            $left = $event->seatsLeft();
            $waitlist = false;

            if ($left !== null && count($seats) > $left) {
                if ($total <= 0 && $event->waitlist_enabled && ! $atDesk) {
                    $waitlist = true;
                } else {
                    $this->fail($left === 0 ? 'This event is fully booked.' : "Only {$left} seat(s) left.", 'lines');
                }
            }

            $method = match (true) {
                $total <= 0 => EventOrder::METHOD_FREE,
                in_array($payWith, [EventOrder::METHOD_LENCO, EventOrder::METHOD_OFFICE, EventOrder::METHOD_CASH, EventOrder::METHOD_BANK], true) => $payWith,
                default => $this->fail('Choose how you will pay.', 'pay_with'),
            };

            $reference = EventOrder::newReference();
            $order = EventOrder::create([
                'reference' => $reference,
                'chamber_event_id' => $event->id,
                'user_id' => $user?->id,
                'business_profile_id' => $business?->id,
                'buyer_name' => trim($buyer['name']),
                'buyer_email' => strtolower(trim($buyer['email'])),
                'buyer_phone' => $buyer['phone'] ?? null,
                'total' => $total,
                'status' => $total <= 0 ? EventOrder::STATUS_FREE : EventOrder::STATUS_PENDING,
                'payment_method' => $method,
                'gateway_reference' => $method === EventOrder::METHOD_LENCO ? $reference : null,
                'expires_at' => match ($method) {
                    EventOrder::METHOD_LENCO => now()->addMinutes(self::ONLINE_HOLD_MINUTES),
                    EventOrder::METHOD_OFFICE => now()->addHours((int) Setting::get('events.office_hold_hours', self::DEFAULT_OFFICE_HOLD_HOURS)),
                    default => null,
                },
            ]);

            $ticketStatus = match (true) {
                $waitlist => EventTicket::STATUS_WAITLISTED,
                $total <= 0 => EventTicket::STATUS_VALID,
                default => EventTicket::STATUS_RESERVED,
            };

            foreach ($seats as $seat) {
                $order->tickets()->create([
                    'chamber_event_id' => $event->id,
                    'event_ticket_type_id' => $seat['type']->id,
                    'attendee_name' => trim($seat['attendee']['name']),
                    'attendee_email' => filled($seat['attendee']['email'] ?? null) ? strtolower(trim($seat['attendee']['email'])) : null,
                    'attendee_phone' => $seat['attendee']['phone'] ?? null,
                    'price' => $seat['type']->price,
                    'status' => $ticketStatus,
                ]);
            }

            return $order;
        });

        if ($order->status === EventOrder::STATUS_FREE) {
            $this->payments->issue($order);
        } elseif ($order->payment_method === EventOrder::METHOD_OFFICE) {
            $this->payments->sendPayAtOfficeInstructions($order);
        }

        return $order->fresh(['tickets', 'event']);
    }

    /** Member pricing & delegation capacity are per business: seats on member / restricted tickets are capped. */
    private function checkBusinessLimit(ChamberEvent $event, ?BusinessProfile $business, int $newSeats): void
    {
        if (! $business || $newSeats === 0) {
            return;
        }

        $limit = $business->eventDelegateLimit($event);
        if (! $limit) {
            return;
        }

        $restrictedTypeIds = $event->audience === ChamberEvent::AUDIENCE_PUBLIC
            ? $event->ticketTypes()
                ->where(fn ($q) => $q->whereNotNull('audience_restriction')->orWhereNotNull('eligible_tier_ids'))
                ->pluck('id')
            : $event->ticketTypes()->pluck('id');

        $already = EventTicket::query()
            ->where('chamber_event_id', $event->id)
            ->whereIn('event_ticket_type_id', $restrictedTypeIds)
            ->whereIn('status', [EventTicket::STATUS_VALID, EventTicket::STATUS_RESERVED, EventTicket::STATUS_WAITLISTED])
            ->whereHas('order', fn ($q) => $q->where('business_profile_id', $business->id))
            ->count();

        if ($already + $newSeats > $limit) {
            $left = max(0, $limit - $already);
            $source = $event->per_business_limit !== null
                ? "Each member business can book {$limit} member seat(s)"
                : ($business->membershipTier?->name ?? 'Your membership tier') . " allows up to {$limit} delegate seat(s) per event";
            $this->fail(
                "{$source}; {$business->company_name} has {$left} left."
                . ($event->audience === ChamberEvent::AUDIENCE_PUBLIC ? ' Choose a standard ticket for extra people.' : ''),
                'lines'
            );
        }
    }

    /** @return never */
    private function fail(string $message, string $field = 'event'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
