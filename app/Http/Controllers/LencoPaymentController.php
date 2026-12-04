<?php

namespace App\Http\Controllers;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Services\LencoPaymentService;
use App\Services\PaymentSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LencoPaymentController extends Controller
{
    public function __construct(
        private LencoPaymentService $lenco,
        private PaymentSettlementService $settlement,
    ) {}

    /**
     * Initiate a Lenco online payment for an invoice or business profile.
     */
    public function initiate(Request $request): JsonResponse
    {
        if (! $this->lenco->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Online payments (Lenco) are not configured yet. Please add LENCO_PUBLIC_KEY and LENCO_SECRET_KEY in .env.',
            ], 422);
        }

        $validated = $request->validate([
            'profile_id' => 'required|integer|exists:business_profiles,id',
            'invoice_id' => 'nullable|integer|exists:invoices,id',
            'amount' => 'nullable|numeric|min:1',
        ]);

        $profile = BusinessProfile::where('id', $validated['profile_id'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $invoice = null;
        if (! empty($validated['invoice_id'])) {
            $invoice = Invoice::where('id', $validated['invoice_id'])
                ->where('profile_id', $profile->id)
                ->first();
        } else {
            $invoice = Invoice::where('profile_id', $profile->id)
                ->whereIn('status', ['Unpaid', 'Partially Paid'])
                ->oldest('id')
                ->first();
        }

        $amount = (float) ($validated['amount'] ?? $invoice?->amount ?? max(0, (float) $profile->annual_fee - (float) $profile->total_paid));
        if ($amount <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No outstanding balance due for this business.',
            ], 422);
        }

        $payment = $this->settlement->initiateLencoPayment($profile, $invoice, $amount);
        $user = auth()->user();
        $nameParts = explode(' ', trim((string) ($user?->name ?? $profile->company_name)), 2);

        return response()->json([
            'ok' => true,
            'key' => $this->lenco->getPublicKey(),
            'reference' => $payment->gateway_reference,
            'amount' => round($amount, 2),
            'currency' => 'ZMW',
            'email' => $profile->contact_email ?: $user?->email,
            'channels' => ['card', 'mobile-money'],
            'customer' => [
                'firstName' => $nameParts[0] ?: 'Member',
                'lastName' => $nameParts[1] ?? $profile->company_name,
                'phone' => $profile->phone ?: '',
            ],
        ]);
    }

    /**
     * Verify a Lenco payment server-side right after inline checkout completes,
     * generate the Receipt PDF, and auto-approve the business profile.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => 'required|string|max:120',
        ]);

        $payment = BusinessPayment::with('profile')
            ->where('gateway_reference', $validated['reference'])
            ->first();

        if (! $payment || (int) $payment->profile?->user_id !== (int) auth()->id()) {
            return response()->json([
                'ok' => false,
                'message' => 'Payment record not found.',
            ], 404);
        }

        if ($payment->status === 'verified' && ! blank($payment->receipt_pdf_path)) {
            return response()->json([
                'ok' => true,
                'message' => 'Payment already verified! Receipt is ready.',
                'receipt_url' => route('profile.business.receipt.download', $payment),
                'profile_status' => $payment->profile?->status,
            ]);
        }

        $result = $this->lenco->verifyTransaction($payment->gateway_reference);

        if (! $result['verified']) {
            if (in_array($result['status'], ['failed', 'declined', 'cancelled'], true)) {
                $payment->update([
                    'status' => 'failed',
                    'gateway_payload' => $result['payload'],
                ]);
            }

            return response()->json([
                'ok' => false,
                'message' => $result['message'],
            ], 422);
        }

        $settled = $this->settlement->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: null,
            channel: $result['channel'],
            gatewayPayload: $result['payload'],
        );

        return response()->json([
            'ok' => true,
            'message' => 'Payment verified via Lenco! Your receipt has been generated and membership approved.',
            'receipt_url' => route('profile.business.receipt.download', $settled),
            'profile_status' => $settled->profile?->status,
        ]);
    }

    /**
     * Server-to-server Lenco webhook handler (idempotent backup for online payments).
     */
    public function webhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Lenco-Signature') ?? $request->header('x-lenco-signature');

        if (! $this->lenco->verifyWebhookSignature($rawBody, $signature)) {
            Log::warning('Lenco webhook rejected: invalid signature');

            return response()->json(['status' => 'invalid_signature'], 401);
        }

        $payload = json_decode($rawBody, true) ?? [];
        $event = strtolower((string) ($payload['event'] ?? ''));
        $data = $payload['data'] ?? [];
        $reference = (string) ($data['reference'] ?? '');

        if ($reference === '') {
            return response()->json(['status' => 'ignored']);
        }

        $payment = BusinessPayment::where('gateway_reference', $reference)->first();
        if (! $payment) {
            return response()->json(['status' => 'not_found']);
        }

        if (in_array($event, ['collection.successful', 'transaction.successful'], true)) {
            $channel = (string) ($data['type'] ?? $data['paymentMethod'] ?? 'Lenco Online');

            $this->settlement->settleVerifiedPayment(
                payment: $payment,
                autoApprove: true,
                verifiedBy: null,
                channel: $channel,
                gatewayPayload: $payload,
            );
        } elseif (in_array($event, ['collection.failed', 'transaction.failed'], true) && $payment->status !== 'verified') {
            $payment->update([
                'status' => 'failed',
                'gateway_payload' => $payload,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}
