<?php

namespace App\Services;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use Illuminate\Support\Facades\Log;

/**
 * Confirms online (Lenco) payments with the gateway. Every checkout is saved as an "initiated" payment
 * before the member pays, so a payment is never lost when the browser closes before it reports back:
 * the scheduler, the admin ("Check with Lenco") or the member can confirm it later.
 */
class LencoReconciliationService
{
    /** Lenco statuses that mean the checkout will never complete. */
    private const DEAD_STATUSES = ['failed', 'cancelled', 'canceled', 'declined', 'expired', 'reversed'];

    public function __construct(
        private LencoPaymentService $lenco,
        private PaymentSettlementService $settlement,
    ) {}

    /**
     * @return array{ok: bool, message: string, payment: BusinessPayment}
     */
    public function confirm(BusinessPayment $payment): array
    {
        if ($payment->status === 'verified') {
            return ['ok' => true, 'message' => 'This payment is already approved.', 'payment' => $payment];
        }

        if ($payment->gateway !== 'lenco' || blank($payment->gateway_reference)) {
            return ['ok' => false, 'message' => 'Only online (Lenco) payments can be checked with Lenco.', 'payment' => $payment];
        }

        $result = $this->lenco->verifyTransaction($payment->gateway_reference);

        if (! $result['verified']) {
            if (in_array($result['status'], self::DEAD_STATUSES, true)) {
                $payment->update(['status' => 'failed', 'gateway_payload' => $result['payload'] ?: $payment->gateway_payload]);
            }

            return ['ok' => false, 'message' => $result['message'], 'payment' => $payment->fresh()];
        }

        // Trust the amount Lenco actually collected over the amount the member intended to pay.
        if ($result['amount'] > 0 && abs($result['amount'] - (float) $payment->amount) > 0.009) {
            $payment->update(['amount' => $result['amount']]);
        }

        $settled = $this->settlement->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: null,
            channel: $result['channel'],
            gatewayPayload: $result['payload'],
        );

        return ['ok' => true, 'message' => 'Lenco confirmed ZMW ' . number_format((float) $settled->amount, 2) . '. Payment approved and receipt issued.', 'payment' => $settled];
    }

    /**
     * Record a Lenco payment the system never saw (e.g. made before checkouts were saved), using the
     * reference from the Lenco dashboard or the member's receipt. Lenco must confirm it first.
     *
     * @return array{ok: bool, message: string, payment: ?BusinessPayment}
     */
    public function recordByReference(BusinessProfile $profile, string $reference, ?int $invoiceId = null): array
    {
        $reference = trim($reference);

        $existing = BusinessPayment::where('gateway_reference', $reference)->first();
        if ($existing) {
            if ((int) $existing->profile_id !== (int) $profile->id) {
                return ['ok' => false, 'message' => 'That reference is already recorded against another business.', 'payment' => null];
            }

            return $this->confirm($existing);
        }

        $result = $this->lenco->verifyTransaction($reference);
        if (! $result['verified']) {
            return ['ok' => false, 'message' => 'Lenco did not confirm this reference: ' . $result['message'], 'payment' => null];
        }

        $payment = BusinessPayment::create([
            'profile_id' => $profile->id,
            'invoice_id' => $invoiceId,
            'amount' => $result['amount'],
            'payment_method' => $result['channel'],
            'gateway' => 'lenco',
            'gateway_reference' => $reference,
            'status' => 'initiated',
            'reference' => $reference,
            'reference_number' => $reference,
            'payment_date' => now()->toDateString(),
        ]);

        $settled = $this->settlement->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: auth()->id(),
            channel: $result['channel'],
            gatewayPayload: $result['payload'],
        );

        return ['ok' => true, 'message' => 'Lenco confirmed ZMW ' . number_format((float) $settled->amount, 2) . '. Payment recorded and receipt issued.', 'payment' => $settled];
    }

    /**
     * Confirm checkouts from the last $windowHours that are not approved yet (including ones the member
     * closed, since mobile money can succeed after the popup closes). Older unconfirmed ones are marked
     * not completed and no longer checked.
     *
     * @return array{confirmed: int, abandoned: int, waiting: int}
     */
    public function reconcilePending(int $windowHours = 48): array
    {
        $counts = ['confirmed' => 0, 'abandoned' => 0, 'waiting' => 0];
        $cutoff = now()->subHours($windowHours);

        $counts['abandoned'] = BusinessPayment::where('gateway', 'lenco')
            ->where('status', 'initiated')
            ->where('created_at', '<', $cutoff)
            ->update(['status' => 'failed']);

        BusinessPayment::where('gateway', 'lenco')
            ->whereIn('status', ['initiated', 'failed'])
            ->where('created_at', '>=', $cutoff)
            ->orderBy('id')
            ->each(function (BusinessPayment $payment) use (&$counts): void {
                try {
                    $outcome = $this->confirm($payment);
                } catch (\Throwable $e) {
                    Log::warning('Lenco reconciliation failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
                    $outcome = ['ok' => false];
                }

                $outcome['ok'] ? $counts['confirmed']++ : $counts['waiting']++;
            });

        return $counts;
    }
}
