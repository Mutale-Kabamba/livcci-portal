<?php

namespace App\Services\Events;

use App\Mail\EventOrderNoticeMail;
use App\Mail\EventTicketMail;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventPrintCharge;
use App\Models\EventTicket;
use App\Models\User;
use App\Services\LencoPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Everything that happens to an order after it is placed: payment (online or at the desk), the ticket
 * email, cancellations / refunds (recorded only — the money goes back outside the system), transfers,
 * check-in and office print fees.
 */
class EventPaymentService
{
    public function __construct(
        private TicketRenderer $renderer,
        private LencoPaymentService $lenco,
    ) {}

    // ── Payment ──────────────────────────────────────────────────

    /** Confirm an online checkout with Lenco; safe to call repeatedly (browser, webhook, scheduler). */
    public function confirmOnline(EventOrder $order, ?array $webhookPayload = null): array
    {
        if ($order->isSettled()) {
            return ['ok' => true, 'message' => 'Payment already confirmed.', 'order' => $order];
        }
        if (in_array($order->status, [EventOrder::STATUS_CANCELLED, EventOrder::STATUS_REFUNDED], true)) {
            Log::warning('Online payment check for a cancelled event order', ['order' => $order->reference]);

            return ['ok' => false, 'message' => 'This booking was cancelled. Please contact the chamber.', 'order' => $order];
        }

        $result = $this->lenco->verifyTransaction((string) $order->gateway_reference);
        if (! $result['verified']) {
            return ['ok' => false, 'message' => $result['message'], 'order' => $order];
        }

        if ($result['amount'] > 0 && $result['amount'] + 0.009 < (float) $order->total) {
            Log::warning('Event payment amount is below the order total', ['order' => $order->reference, 'paid' => $result['amount']]);

            return ['ok' => false, 'message' => 'The amount paid is less than the order total. Please contact the chamber.', 'order' => $order];
        }

        $order = $this->markPaid($order, EventOrder::METHOD_LENCO, null, $order->gateway_reference, null, $webhookPayload ?? $result['payload']);

        return ['ok' => true, 'message' => 'Payment confirmed. Your tickets have been emailed.', 'order' => $order];
    }

    /** Front desk: cash or a bank deposit slip presented at the office. */
    public function recordOfficePayment(EventOrder $order, string $method, User $staff, ?string $reference = null, ?string $proofPath = null): EventOrder
    {
        if (! in_array($method, [EventOrder::METHOD_CASH, EventOrder::METHOD_BANK], true)) {
            throw ValidationException::withMessages(['method' => 'Choose cash or bank deposit.']);
        }
        if ($order->isSettled()) {
            throw ValidationException::withMessages(['order' => 'This order is already paid.']);
        }
        if (in_array($order->status, [EventOrder::STATUS_CANCELLED, EventOrder::STATUS_REFUNDED], true)) {
            throw ValidationException::withMessages(['order' => 'This order was cancelled. Create a new booking instead.']);
        }

        return $this->markPaid($order, $method, $staff, $reference, $proofPath);
    }

    private function markPaid(EventOrder $order, string $method, ?User $staff, ?string $reference, ?string $proofPath, ?array $payload = null): EventOrder
    {
        $settled = DB::transaction(function () use ($order, $method, $staff, $reference, $proofPath, $payload) {
            $locked = EventOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->isSettled()) {
                return null;
            }

            // A late online payment for an expired hold is still honoured: the person paid.
            if ($locked->status === EventOrder::STATUS_EXPIRED) {
                Log::info('Settling an expired event order (late payment)', ['order' => $locked->reference]);
            }

            $locked->update([
                'status' => EventOrder::STATUS_PAID,
                'payment_method' => $method,
                'payment_reference' => $reference,
                'proof_of_payment_path' => $proofPath ?? $locked->proof_of_payment_path,
                'gateway_payload' => $payload ?? $locked->gateway_payload,
                'received_by' => $staff?->id,
                'paid_at' => now(),
                'expires_at' => null,
                'receipt_number' => $this->nextReceiptNumber(),
            ]);

            $locked->tickets()
                ->whereIn('status', [EventTicket::STATUS_RESERVED, EventTicket::STATUS_CANCELLED])
                ->update(['status' => EventTicket::STATUS_VALID]);

            return $locked;
        });

        if (! $settled) {
            return $order->fresh();
        }

        $this->issue($settled->fresh());

        return $settled->fresh();
    }

    private function nextReceiptNumber(): string
    {
        $prefix = 'LIV-EVR-' . now()->format('Y') . '-';
        $last = EventOrder::where('receipt_number', 'like', $prefix . '%')->orderByDesc('receipt_number')->value('receipt_number');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    // ── Delivery ─────────────────────────────────────────────────

    /** Store the receipt (paid orders) and email the tickets with the event details. */
    public function issue(EventOrder $order): void
    {
        $order->loadMissing(['event', 'tickets.ticketType']);

        if ($order->status === EventOrder::STATUS_PAID && blank($order->receipt_path)) {
            try {
                $order->update(['receipt_path' => $this->renderer->storeReceipt($order)]);
            } catch (\Throwable $e) {
                Log::warning('Event receipt PDF failed', ['order' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        $this->sendTickets($order);
    }

    /** Email the buyer all tickets, and each attendee with a different email their own. */
    public function sendTickets(EventOrder $order, ?EventTicket $only = null): void
    {
        $order->loadMissing(['event', 'tickets.ticketType']);

        $this->send($order->buyer_email, new EventTicketMail($order), $order);

        $order->tickets
            ->filter(fn (EventTicket $t) => filled($t->attendee_email)
                && strcasecmp($t->attendee_email, $order->buyer_email) !== 0
                && in_array($t->status, [EventTicket::STATUS_VALID, EventTicket::STATUS_WAITLISTED], true)
                && (! $only || $only->is($t)))
            ->each(fn (EventTicket $t) => $this->send($t->attendee_email, new EventTicketMail($order, $t), $order));
    }

    public function sendPayAtOfficeInstructions(EventOrder $order): void
    {
        $this->send($order->buyer_email, new EventOrderNoticeMail($order, EventOrderNoticeMail::PAY_AT_OFFICE), $order);
    }

    private function send(string $to, $mailable, EventOrder $order): void
    {
        try {
            Mail::to($to)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('Event email failed', ['order' => $order->reference, 'to' => $to, 'error' => $e->getMessage()]);
        }
    }

    // ── Cancellations, refunds, waitlist ─────────────────────────

    public function cancelOrder(EventOrder $order, ?User $staff = null, ?string $note = null, bool $notify = true): EventOrder
    {
        if (in_array($order->status, [EventOrder::STATUS_CANCELLED, EventOrder::STATUS_REFUNDED], true)) {
            return $order;
        }

        DB::transaction(function () use ($order, $staff, $note) {
            $order->update([
                'status' => EventOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'refund_note' => $note ?? $order->refund_note,
                'refunded_by' => $staff?->id ?? $order->refunded_by,
            ]);
            $order->tickets()->where('status', '!=', EventTicket::STATUS_CANCELLED)->update(['status' => EventTicket::STATUS_CANCELLED]);
        });

        if ($notify) {
            $this->send($order->buyer_email, new EventOrderNoticeMail($order->fresh('event'), EventOrderNoticeMail::CANCELLED), $order);
        }
        $this->promoteWaitlist($order->event);

        return $order->fresh();
    }

    /** Record that money was returned (outside the system) and void the tickets. */
    public function refund(EventOrder $order, string $method, string $note, User $staff): EventOrder
    {
        if ($order->status !== EventOrder::STATUS_PAID) {
            throw ValidationException::withMessages(['order' => 'Only paid orders can be refunded.']);
        }

        DB::transaction(function () use ($order, $method, $note, $staff) {
            $order->update([
                'status' => EventOrder::STATUS_REFUNDED,
                'refund_method' => $method,
                'refund_note' => $note,
                'refunded_by' => $staff->id,
                'refunded_at' => now(),
                'cancelled_at' => now(),
            ]);
            $order->tickets()->update(['status' => EventTicket::STATUS_CANCELLED]);
        });

        $this->send($order->buyer_email, new EventOrderNoticeMail($order->fresh('event'), EventOrderNoticeMail::REFUNDED), $order);
        $this->promoteWaitlist($order->event);

        return $order->fresh();
    }

    /** Cancel one seat of an order (the rest stay valid). Paid seats are recorded in the note. */
    public function cancelTicket(EventTicket $ticket, User $staff, ?string $note = null): EventTicket
    {
        $ticket->update(['status' => EventTicket::STATUS_CANCELLED]);

        $order = $ticket->order;
        if ($note) {
            $order->update(['refund_note' => trim(($order->refund_note ? $order->refund_note . "\n" : '') . "Ticket {$ticket->code}: {$note}")]);
        }
        if ($order->tickets()->where('status', '!=', EventTicket::STATUS_CANCELLED)->doesntExist()) {
            $order->update(['status' => EventOrder::STATUS_CANCELLED, 'cancelled_at' => now(), 'refunded_by' => $staff->id]);
        }

        $this->promoteWaitlist($ticket->event);

        return $ticket->fresh();
    }

    /** Fill freed seats from the waitlist, oldest first, and tell each person. */
    public function promoteWaitlist(ChamberEvent $event): int
    {
        $event = $event->fresh();
        if (! $event->waitlist_enabled) {
            return 0;
        }

        $promoted = 0;
        while (($left = $event->seatsLeft()) === null || $left > 0) {
            $ticket = $event->tickets()->where('status', EventTicket::STATUS_WAITLISTED)->oldest('id')->first();
            if (! $ticket) {
                break;
            }
            $ticket->update(['status' => EventTicket::STATUS_VALID]);
            $promoted++;
            $order = $ticket->order()->with(['event', 'tickets.ticketType'])->first();
            $this->send($ticket->attendee_email ?: $order->buyer_email, new EventTicketMail($order, $ticket, promoted: true), $order);
        }

        return $promoted;
    }

    /** Release seats held by orders nobody paid for in time (scheduler). */
    public function expireStale(): int
    {
        $count = 0;
        EventOrder::query()
            ->where('status', EventOrder::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->with('event')
            ->each(function (EventOrder $order) use (&$count) {
                // Give online checkouts one last check, in case the payment went through.
                if ($order->payment_method === EventOrder::METHOD_LENCO && $this->lenco->isConfigured()) {
                    if ($this->confirmOnline($order)['ok']) {
                        return;
                    }
                }

                $order->update(['status' => EventOrder::STATUS_EXPIRED, 'cancelled_at' => now()]);
                $order->tickets()->update(['status' => EventTicket::STATUS_CANCELLED]);
                $this->promoteWaitlist($order->event);
                $count++;
            });

        return $count;
    }

    // ── Changes, door and desk ───────────────────────────────────

    /** Give a seat to someone else. A new code is issued, so the old QR no longer works. */
    public function transfer(EventTicket $ticket, string $name, ?string $email, ?string $phone = null): EventTicket
    {
        if (! $ticket->isValid() || $ticket->checked_in_at) {
            throw ValidationException::withMessages(['ticket' => 'Only valid tickets that have not been used can be transferred.']);
        }

        $ticket->update([
            'transferred_from' => $ticket->attendee_name,
            'attendee_name' => trim($name),
            'attendee_email' => filled($email) ? strtolower(trim($email)) : null,
            'attendee_phone' => $phone,
            'code' => EventTicket::newCode(),
            'qr_token' => EventTicket::newToken(),
        ]);

        $order = $ticket->order()->with(['event', 'tickets.ticketType'])->first();
        $this->send($ticket->attendee_email ?: $order->buyer_email, new EventTicketMail($order, $ticket->fresh()), $order);

        return $ticket->fresh();
    }

    /**
     * @return array{ok: bool, state: string, message: string, ticket: ?EventTicket}
     *   state: checked_in | already | invalid | not_paid | cancelled | wrong_event
     */
    public function checkIn(string $codeOrToken, ChamberEvent $event, User $staff): array
    {
        $ticket = $this->findTicket($codeOrToken);

        if (! $ticket) {
            return ['ok' => false, 'state' => 'invalid', 'message' => 'No ticket matches that code.', 'ticket' => null];
        }
        if ($ticket->chamber_event_id !== $event->id) {
            return ['ok' => false, 'state' => 'wrong_event', 'message' => 'This ticket is for ' . $ticket->event?->title . '.', 'ticket' => $ticket];
        }

        return match ($ticket->status) {
            EventTicket::STATUS_CANCELLED => ['ok' => false, 'state' => 'cancelled', 'message' => 'This ticket was cancelled.', 'ticket' => $ticket],
            EventTicket::STATUS_RESERVED => ['ok' => false, 'state' => 'not_paid', 'message' => 'This ticket has not been paid for. Send the guest to the front desk.', 'ticket' => $ticket],
            EventTicket::STATUS_WAITLISTED => ['ok' => false, 'state' => 'not_paid', 'message' => 'This person is on the waitlist and has no seat yet.', 'ticket' => $ticket],
            default => $this->admit($ticket, $staff),
        };
    }

    private function admit(EventTicket $ticket, User $staff): array
    {
        $updated = EventTicket::whereKey($ticket->id)->whereNull('checked_in_at')
            ->update(['checked_in_at' => now(), 'checked_in_by' => $staff->id]);

        $ticket->refresh();
        if (! $updated) {
            return [
                'ok' => false,
                'state' => 'already',
                'message' => 'Already checked in at ' . $ticket->checked_in_at?->timezone(ChamberEvent::TZ)->format('H:i, j M') . '.',
                'ticket' => $ticket,
            ];
        }

        return ['ok' => true, 'state' => 'checked_in', 'message' => 'Welcome, ' . $ticket->attendee_name . '!', 'ticket' => $ticket];
    }

    public function undoCheckIn(EventTicket $ticket): EventTicket
    {
        $ticket->update(['checked_in_at' => null, 'checked_in_by' => null]);

        return $ticket->fresh();
    }

    /** A scanned QR holds the verify URL (…/t/{token}); staff may also type the printed code. */
    public function findTicket(string $input): ?EventTicket
    {
        $input = trim($input);
        if (preg_match('~/t/([A-Za-z0-9]{20,64})~', $input, $m)) {
            $input = $m[1];
        }

        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
        if (strlen($code) === 8) {
            $code = substr($code, 0, 4) . '-' . substr($code, 4);
        }

        return EventTicket::with(['event', 'ticketType', 'order'])
            ->where('qr_token', $input)
            ->orWhere('code', $code)
            ->first();
    }

    public function chargePrint(EventTicket $ticket, string $method, User $staff): EventPrintCharge
    {
        if (! array_key_exists($method, EventPrintCharge::METHODS)) {
            throw ValidationException::withMessages(['method' => 'Choose how the print fee was paid.']);
        }

        return $ticket->printCharges()->create([
            'amount' => $method === 'waived' ? 0 : $ticket->event->effectivePrintFee(),
            'method' => $method,
            'received_by' => $staff->id,
        ]);
    }
}
