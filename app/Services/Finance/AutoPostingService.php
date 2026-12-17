<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\CostCentre;
use App\Models\EventOrder;
use App\Models\EventPrintCharge;
use App\Models\FinanceAuditLog;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\MembershipSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns what already happens in the portal into journal entries (accrual basis):
 *  - Invoice issued        Dr Membership receivables          Cr Subscriptions / Registration fees
 *  - Payment approved      Dr Bank / Cash / Lenco             Cr Membership receivables (any excess: income
 *                          not yet invoiced, then member credit)
 *  - Event order paid      Dr Bank / Cash / Lenco             Cr Event income (event's cost centre)
 *  - Event order refunded  Dr Event income                    Cr Bank / Cash / Lenco / customer credit
 *  - Ticket print fee      Dr Cash / Bank                     Cr Ticket printing fees
 * Each source posts once per event (unique source key), so re-running is always safe.
 */
class AutoPostingService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    /** Run a posting without ever breaking the flow that triggered it: failures are logged for the backfill to retry. */
    public function safely(callable $post, Model $source, string $event): void
    {
        try {
            $post();
        } catch (UniqueConstraintViolationException) {
            // Already posted by a concurrent request.
        } catch (\Throwable $e) {
            Log::error('Ledger auto-posting failed', ['source' => $source::class, 'id' => $source->getKey(), 'event' => $event, 'error' => $e->getMessage()]);
            try {
                FinanceAuditLog::record('posting.failed', "Could not post {$event} for " . class_basename($source) . " #{$source->getKey()}: {$e->getMessage()}", $source);
            } catch (\Throwable) {
            }
        }
    }

    public function isPosted(Model $source, string $event): bool
    {
        return JournalEntry::where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('source_event', $event)
            ->exists();
    }

    // ── Membership ───────────────────────────────────────────────

    public function postInvoice(Invoice $invoice): ?JournalEntry
    {
        $amount = round((float) $invoice->amount, 2);
        if ($amount <= 0 || $this->isPosted($invoice, 'issued')) {
            return null;
        }

        $profile = BusinessProfile::withTrashed()->find($invoice->profile_id);
        if (! $profile) {
            return null;
        }

        // Split the invoice into subscription and one-time registration fee.
        $subscription = MembershipSubscription::where('invoice_id', $invoice->id)->first();
        $registrationLeft = max(0, round((float) $profile->registration_fee - $this->charged($profile, 'registration_income'), 2));
        $subscriptionCharge = $subscription ? round((float) $subscription->amount_due, 2) : round(max(0, (float) $profile->annual_fee), 2);
        $registration = min(max(0, round($amount - $subscriptionCharge, 2)), $registrationLeft);
        $subscriptionCharge = $subscription ? max($subscriptionCharge, round($amount - $registration, 2)) : round($amount - $registration, 2);
        // A renewal invoice is reduced by credit carried from last year: that part is paid from the member's credit.
        $fromCredit = round($subscriptionCharge + $registration - $amount, 2);

        $mem = CostCentre::byCode('MEM')?->id;
        $lines = [
            ['account_id' => Account::system('member_receivables')->id, 'business_profile_id' => $profile->id, 'debit' => $amount, 'description' => $invoice->invoice_number],
        ];
        if ($fromCredit > 0) {
            $lines[] = ['account_id' => Account::system('member_credits')->id, 'business_profile_id' => $profile->id, 'debit' => $fromCredit, 'description' => 'Credit carried forward applied'];
        }
        if ($subscriptionCharge > 0) {
            $lines[] = ['account_id' => Account::system('subscription_income')->id, 'cost_centre_id' => $mem, 'business_profile_id' => $profile->id, 'credit' => $subscriptionCharge,
                'description' => 'Subscription' . ($subscription ? ' ' . $subscription->year : '')];
        }
        if ($registration > 0) {
            $lines[] = ['account_id' => Account::system('registration_income')->id, 'cost_centre_id' => $mem, 'business_profile_id' => $profile->id, 'credit' => $registration, 'description' => 'Registration fee'];
        }

        return $this->ledger->post([
            'entry_date' => $this->ledger->openDate($invoice->created_at ?? now()),
            'description' => "Invoice {$invoice->invoice_number}: {$profile->company_name}",
            'reference' => $invoice->invoice_number,
            'source' => $invoice,
            'source_event' => 'issued',
        ], $lines);
    }

    public function postPayment(BusinessPayment $payment): ?JournalEntry
    {
        $amount = round((float) $payment->amount, 2);
        if ($payment->status !== 'verified' || $amount <= 0 || $this->isPosted($payment, 'received')) {
            return null;
        }

        $profile = BusinessProfile::withTrashed()->find($payment->profile_id);
        if (! $profile) {
            return null;
        }

        $receivables = Account::system('member_receivables');
        $owed = max(0, $this->ledger->balance($receivables, businessProfileId: $profile->id));
        $toReceivable = min($amount, $owed);
        $excess = round($amount - $toReceivable, 2);

        // Money for charges that were never invoiced (e.g. a registration fee on a business added by staff)
        // is income now; anything beyond what the member owes is held as their credit.
        $registration = $subscription = 0.0;
        if ($excess > 0) {
            $registration = min($excess, max(0, round((float) $profile->registration_fee - $this->charged($profile, 'registration_income'), 2)));
            $subscriptionsDue = (float) MembershipSubscription::where('business_profile_id', $profile->id)->sum('amount_due');
            $subscription = min(round($excess - $registration, 2), max(0, round($subscriptionsDue - $this->charged($profile, 'subscription_income'), 2)));
        }
        $credit = round($excess - $registration - $subscription, 2);

        $mem = CostCentre::byCode('MEM')?->id;
        $lines = [
            ['account_id' => $this->moneyAccount($payment->gateway === 'lenco' ? 'lenco' : $payment->payment_method)->id, 'cost_centre_id' => $mem, 'debit' => $amount, 'description' => $payment->payment_method],
            ['account_id' => $receivables->id, 'business_profile_id' => $profile->id, 'credit' => $toReceivable],
            ['account_id' => Account::system('registration_income')->id, 'cost_centre_id' => $mem, 'business_profile_id' => $profile->id, 'credit' => $registration, 'description' => 'Registration fee (not invoiced)'],
            ['account_id' => Account::system('subscription_income')->id, 'cost_centre_id' => $mem, 'business_profile_id' => $profile->id, 'credit' => $subscription, 'description' => 'Subscription (not invoiced)'],
            ['account_id' => Account::system('member_credits')->id, 'business_profile_id' => $profile->id, 'credit' => $credit, 'description' => 'Paid in advance'],
        ];

        return $this->ledger->post([
            'entry_date' => $this->ledger->openDate($payment->payment_date ?? $payment->verified_at ?? now()),
            'description' => "Payment {$payment->receipt_number}: {$profile->company_name}",
            'reference' => $payment->reference ?: $payment->reference_number,
            'source' => $payment,
            'source_event' => 'received',
        ], $lines);
    }

    // ── Events ───────────────────────────────────────────────────

    public function postEventOrderPaid(EventOrder $order): ?JournalEntry
    {
        $amount = round((float) $order->total, 2);
        if ($amount <= 0 || ! in_array($order->status, [EventOrder::STATUS_PAID, EventOrder::STATUS_REFUNDED], true) || $this->isPosted($order, 'paid')) {
            return null;
        }

        $event = $order->event;
        $centre = $event ? CostCentre::forEvent($event)->id : CostCentre::byCode('EVT')?->id;

        return $this->ledger->post([
            'entry_date' => $this->ledger->openDate($order->paid_at ?? $order->updated_at ?? now()),
            'description' => "Event order {$order->reference}: {$order->buyer_name}" . ($event ? " ({$event->title})" : ''),
            'reference' => $order->receipt_number ?: $order->reference,
            'source' => $order,
            'source_event' => 'paid',
        ], [
            ['account_id' => $this->moneyAccount($order->payment_method)->id, 'cost_centre_id' => $centre, 'debit' => $amount, 'description' => $order->methodLabel()],
            ['account_id' => Account::system('event_income')->id, 'cost_centre_id' => $centre, 'business_profile_id' => $order->business_profile_id, 'credit' => $amount],
        ]);
    }

    public function postEventOrderRefund(EventOrder $order): ?JournalEntry
    {
        $amount = round((float) $order->total, 2);
        if ($amount <= 0 || $order->status !== EventOrder::STATUS_REFUNDED || $this->isPosted($order, 'refunded')) {
            return null;
        }
        // The sale must be in the books before it can be refunded.
        $this->postEventOrderPaid($order);

        $event = $order->event;
        $centre = $event ? CostCentre::forEvent($event)->id : CostCentre::byCode('EVT')?->id;
        $paidFrom = $order->refund_method === 'credit'
            ? Account::system('member_credits')
            : $this->moneyAccount($order->refund_method);

        return $this->ledger->post([
            'entry_date' => $this->ledger->openDate($order->refunded_at ?? now()),
            'description' => "Refund of event order {$order->reference}: {$order->buyer_name}",
            'reference' => $order->reference,
            'source' => $order,
            'source_event' => 'refunded',
        ], [
            ['account_id' => Account::system('event_income')->id, 'cost_centre_id' => $centre, 'business_profile_id' => $order->business_profile_id, 'debit' => $amount, 'description' => 'Refund'],
            ['account_id' => $paidFrom->id, 'cost_centre_id' => $centre, 'business_profile_id' => $order->refund_method === 'credit' ? $order->business_profile_id : null, 'credit' => $amount,
                'description' => EventOrder::REFUND_METHODS[$order->refund_method] ?? $order->refund_method],
        ]);
    }

    public function postPrintCharge(EventPrintCharge $charge): ?JournalEntry
    {
        $amount = round((float) $charge->amount, 2);
        if ($amount <= 0 || $charge->method === 'waived' || $this->isPosted($charge, 'received')) {
            return null;
        }

        $event = $charge->ticket?->event;
        $centre = $event ? CostCentre::forEvent($event)->id : CostCentre::byCode('EVT')?->id;

        return $this->ledger->post([
            'entry_date' => $this->ledger->openDate($charge->created_at ?? now()),
            'description' => 'Ticket print fee' . ($charge->ticket ? " ({$charge->ticket->code})" : ''),
            'source' => $charge,
            'source_event' => 'received',
        ], [
            ['account_id' => $this->moneyAccount($charge->method)->id, 'cost_centre_id' => $centre, 'debit' => $amount],
            ['account_id' => Account::system('print_fee_income')->id, 'cost_centre_id' => $centre, 'credit' => $amount],
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────

    /** Where money landed, from how it was paid. */
    public function moneyAccount(?string $method): Account
    {
        $method = strtolower((string) $method);

        return Account::system(match (true) {
            str_contains($method, 'lenco') => 'lenco',
            str_contains($method, 'cash'), $method === 'office' => 'cash',
            default => 'bank',
        });
    }

    /** Net amount already charged to a member on a dues income account. */
    private function charged(BusinessProfile $profile, string $incomeKey): float
    {
        return $this->ledger->balance(Account::system($incomeKey), businessProfileId: $profile->id);
    }

    /**
     * Post everything in the portal that is not in the books yet, in the order it happened (payments by
     * approval time, since payment_date has no time of day), so receivables are raised before the
     * payments that settle them. Returns counts per kind.
     *
     * @return array<string, int>
     */
    public function backfill(bool $dryRun = false): array
    {
        $items = collect()
            ->concat(Invoice::all()->map(fn ($i) => [$i->created_at, 1, 'invoices', fn () => $this->postInvoice($i), $i, 'issued']))
            ->concat(BusinessPayment::where('status', 'verified')->get()->map(fn ($p) => [$p->verified_at ?? $p->created_at, 2, 'payments', fn () => $this->postPayment($p), $p, 'received']))
            ->concat(EventOrder::whereIn('status', [EventOrder::STATUS_PAID, EventOrder::STATUS_REFUNDED])->where('total', '>', 0)->get()->flatMap(fn ($o) => array_filter([
                [$o->paid_at ?? $o->created_at, 3, 'event_sales', fn () => $this->postEventOrderPaid($o), $o, 'paid'],
                $o->status === EventOrder::STATUS_REFUNDED ? [$o->refunded_at ?? $o->updated_at, 4, 'event_refunds', fn () => $this->postEventOrderRefund($o), $o, 'refunded'] : null,
            ])))
            ->concat(EventPrintCharge::where('amount', '>', 0)->where('method', '!=', 'waived')->get()->map(fn ($c) => [$c->created_at, 3, 'print_fees', fn () => $this->postPrintCharge($c), $c, 'received']))
            ->sortBy(fn ($item) => sprintf('%s-%d', optional($item[0])->format('Y-m-d H:i:s') ?? '0000', $item[1]))
            ->values();

        $counts = ['invoices' => 0, 'payments' => 0, 'event_sales' => 0, 'event_refunds' => 0, 'print_fees' => 0, 'failed' => 0];

        foreach ($items as [$date, $order, $kind, $post, $source, $event]) {
            if ($this->isPosted($source, $event)) {
                continue;
            }
            if ($dryRun) {
                $counts[$kind]++;

                continue;
            }
            try {
                if (DB::transaction(fn () => $post())) {
                    $counts[$kind]++;
                }
            } catch (\Throwable $e) {
                $counts['failed']++;
                Log::error('Ledger backfill failed', ['source' => $source::class, 'id' => $source->getKey(), 'error' => $e->getMessage()]);
            }
        }

        return $counts;
    }
}
