<?php

namespace App\Http\Controllers;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Services\LencoPaymentService;
use App\Services\PaymentSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LencoPaymentController extends Controller
{
    public function __construct(
        private LencoPaymentService $lenco,
        private PaymentSettlementService $settlement,
    ) {}

    /**
     * Prepare a Lenco online checkout intent (stored in cache — no DB payment row until payment succeeds).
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

        $reference = 'LIVCCI-' . $profile->id . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

        Cache::put('lenco_intent:' . $reference, [
            'user_id' => auth()->id(),
            'profile_id' => $profile->id,
            'invoice_id' => $invoice?->id,
            'amount' => round($amount, 2),
        ], now()->addHours(2));

        $user = auth()->user();
        $nameParts = explode(' ', trim((string) ($user?->name ?? $profile->company_name)), 2);

        return response()->json([
            'ok' => true,
            'key' => $this->lenco->getPublicKey(),
            'reference' => $reference,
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
     * then record the verified payment, generate Receipt PDF, and auto-approve membership.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => 'required|string|max:120',
        ]);

        $reference = $validated['reference'];

        // Idempotency check if already settled
        $existing = BusinessPayment::with('profile')
            ->where('gateway_reference', $reference)
            ->first();

        if ($existing && $existing->status === 'verified' && ! blank($existing->receipt_pdf_path)) {
            return response()->json([
                'ok' => true,
                'message' => 'Payment already verified! Your receipt is ready.',
                'receipt_url' => route('profile.business.receipt.download', $existing),
                'profile_status' => $existing->profile?->status,
            ]);
        }

        $intent = Cache::get('lenco_intent:' . $reference);
        if (! $existing && (! $intent || (int) $intent['user_id'] !== (int) auth()->id())) {
            return response()->json([
                'ok' => false,
                'message' => 'Payment session expired or not found. Please try again.',
            ], 404);
        }

        $result = $this->lenco->verifyTransaction($reference);

        if (! $result['verified']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'],
            ], 422);
        }

        $payment = $existing;
        if (! $payment) {
            $profile = BusinessProfile::where('id', $intent['profile_id'])
                ->where('user_id', auth()->id())
                ->firstOrFail();

            $payment = BusinessPayment::create([
                'profile_id' => $profile->id,
                'invoice_id' => $intent['invoice_id'] ?? null,
                'amount' => $result['amount'] > 0 ? $result['amount'] : (float) $intent['amount'],
                'payment_method' => $result['channel'],
                'gateway' => 'lenco',
                'gateway_reference' => $reference,
                'status' => 'pending_verification',
                'reference' => $reference,
                'reference_number' => $reference,
                'payment_date' => now()->toDateString(),
            ]);
        }

        $settled = $this->settlement->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: null,
            channel: $result['channel'],
            gatewayPayload: $result['payload'],
        );

        Cache::forget('lenco_intent:' . $reference);

        return response()->json([
            'ok' => true,
            'message' => 'Payment verified via Lenco! Receipt generated and membership approved.',
            'receipt_url' => route('profile.business.receipt.download', $settled),
            'profile_status' => $settled->profile?->status,
        ]);
    }

    /**
     * Handle Bank Deposit Proof-of-Payment submission from the Make Payment modal.
     */
    public function submitBankDeposit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'profile_id' => 'required|integer|exists:business_profiles,id',
            'invoice_id' => 'nullable|integer|exists:invoices,id',
            'amount' => 'required|numeric|min:1',
            'reference' => 'required|string|max:120',
            'payment_date' => 'required|date',
            'proof_of_payment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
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

        $path = $request->file('proof_of_payment')->store('proof-of-payments', 'public');

        $this->settlement->submitManualPayment(
            profile: $profile,
            invoice: $invoice,
            amount: (float) $validated['amount'],
            paymentMethod: 'Bank Deposit',
            reference: (string) $validated['reference'],
            paymentDate: (string) $validated['payment_date'],
            proofOfPaymentPath: $path,
        );

        return response()->json([
            'ok' => true,
            'message' => 'Bank deposit proof submitted! Secretariat will verify it and issue your official receipt.',
        ]);
    }

    /**
     * Server-to-server Lenco webhook handler (idempotent backup).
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

        if ($reference === '' || ! in_array($event, ['collection.successful', 'transaction.successful'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $payment = BusinessPayment::where('gateway_reference', $reference)->first();
        if (! $payment) {
            $intent = Cache::get('lenco_intent:' . $reference);
            if (! $intent) {
                return response()->json(['status' => 'not_found']);
            }

            $payment = BusinessPayment::create([
                'profile_id' => $intent['profile_id'],
                'invoice_id' => $intent['invoice_id'] ?? null,
                'amount' => (float) ($data['amount'] ?? $intent['amount']),
                'payment_method' => (string) ($data['type'] ?? $data['paymentMethod'] ?? 'Lenco Online'),
                'gateway' => 'lenco',
                'gateway_reference' => $reference,
                'status' => 'pending_verification',
                'reference' => $reference,
                'reference_number' => $reference,
                'payment_date' => now()->toDateString(),
            ]);
        }

        $this->settlement->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: null,
            channel: (string) ($data['type'] ?? $data['paymentMethod'] ?? 'Lenco Online'),
            gatewayPayload: $payload,
        );

        Cache::forget('lenco_intent:' . $reference);

        return response()->json(['status' => 'ok']);
    }
}
