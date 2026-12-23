<?php

namespace App\Services;

use App\Mail\PaymentReceiptMail;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentSettlementService
{
    /**
     * Create an initiated Lenco payment record before opening the Lenco inline checkout widget.
     */
    public function initiateLencoPayment(
        BusinessProfile $profile,
        ?Invoice $invoice,
        float $amount
    ): BusinessPayment {
        $reference = 'LivCCI-' . $profile->id . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

        return BusinessPayment::create([
            'profile_id' => $profile->id,
            'invoice_id' => $invoice?->id,
            'amount' => $amount,
            'payment_method' => 'Lenco Online',
            'gateway' => 'lenco',
            'gateway_reference' => $reference,
            'status' => 'initiated',
            'reference' => $reference,
            'reference_number' => $reference,
            'payment_date' => now()->toDateString(),
        ]);
    }

    /**
     * Submit a manual payment (Bank Transfer / Cash / Mobile Money POP) for Secretariat verification.
     */
    public function submitManualPayment(
        BusinessProfile $profile,
        ?Invoice $invoice,
        float $amount,
        string $paymentMethod,
        ?string $reference,
        string $paymentDate,
        string $proofOfPaymentPath
    ): BusinessPayment {
        return DB::transaction(function () use (
            $profile,
            $invoice,
            $amount,
            $paymentMethod,
            $reference,
            $paymentDate,
            $proofOfPaymentPath
        ) {
            $payment = BusinessPayment::create([
                'profile_id' => $profile->id,
                'invoice_id' => $invoice?->id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'gateway' => 'manual',
                'status' => 'pending_verification',
                'reference' => $reference ?: ('POP-' . $profile->id . '-' . now()->format('YmdHis')),
                'reference_number' => $reference,
                'proof_of_payment_path' => $proofOfPaymentPath,
                'payment_date' => $paymentDate,
            ]);

            if ($invoice) {
                $invoice->update(['status' => 'Pending Verification']);
            }

            $profile->update(['proof_of_payment_path' => $proofOfPaymentPath]);

            return $payment;
        });
    }

    /**
     * Atomically settle a verified payment (online Lenco or admin-verified POP):
     * - Idempotent: will never double-settle an already verified payment.
     * - Generates & stores official Receipt PDF.
     * - Updates Invoice status & BusinessProfile financial totals + expiry.
     * - Approves the payment only. The business is listed once its details are also approved
     *   (BusinessProfile::syncListing). $autoApprove is kept for backwards compatibility and has no effect.
     * - Emails the official receipt PDF.
     */
    public function settleVerifiedPayment(
        BusinessPayment $payment,
        bool $autoApprove = true,
        ?int $verifiedBy = null,
        ?string $channel = null,
        ?array $gatewayPayload = null
    ): BusinessPayment {
        $settled = DB::transaction(function () use ($payment, $autoApprove, $verifiedBy, $channel, $gatewayPayload) {
            /** @var BusinessPayment $locked */
            $locked = BusinessPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status === 'verified' && ! blank($locked->receipt_pdf_path)) {
                return $locked;
            }

            $profile = BusinessProfile::query()->lockForUpdate()->findOrFail($locked->profile_id);

            $locked->update([
                'status' => 'verified',
                'payment_method' => $channel ?: $locked->payment_method,
                'gateway_payload' => $gatewayPayload ?? $locked->gateway_payload,
                'verified_by' => $verifiedBy,
                'verified_at' => now(),
                'payment_date' => $locked->payment_date ?? now()->toDateString(),
            ]);

            // Update profile financial totals
            $annualFee = (float) ($profile->annual_fee ?? 0);
            if ($annualFee <= 0 && $locked->invoice) {
                $annualFee = (float) $locked->invoice->amount;
            }

            // The one-time registration fee is settled first; only the rest counts toward the subscription.
            $registrationTake = min((float) $locked->amount, $profile->registration_outstanding);
            $subscriptionAmount = round((float) $locked->amount - $registrationTake, 2);
            $newTotalPaid = (float) ($profile->total_paid ?? 0) + $subscriptionAmount;

            $profileUpdates = [
                'annual_fee' => $annualFee,
                'registration_fee_paid' => round((float) $profile->registration_fee_paid + $registrationTake, 2),
                'total_paid' => $newTotalPaid,
                'last_payment_date' => now()->toDateString(),
                // subscription_expiry is set by MembershipStandingService::applyPayment (31 Dec of the latest paid year).
            ];

            // Payment approval (level 2) only updates the money. Listing also needs the business's details
            // approved (level 1); BusinessProfile::syncListing() applies the combined rule below.
            $profile->update($profileUpdates);
            $profile->refresh();

            // Constitution rules: allocate to subscription years (oldest arrears first), then
            // re-evaluate standing so suspension/termination override the auto-approval above.
            $standing = app(MembershipStandingService::class);
            if ($subscriptionAmount > 0) {
                $standing->applyPayment($profile, $subscriptionAmount);
            }
            $profile = $standing->refresh($profile);
            $profile->syncListing();

            // Settle linked invoice or oldest unpaid invoice(s) for this profile
            $invoice = $locked->invoice;
            if (! $invoice) {
                $invoice = Invoice::where('profile_id', $profile->id)
                    ->whereIn('status', ['Unpaid', 'Pending Verification', 'Partially Paid'])
                    ->oldest('id')
                    ->first();
            }

            if ($invoice) {
                $invoiceStatus = ((float) $locked->amount >= (float) $invoice->amount
                        || ($newTotalPaid >= $annualFee && $profile->registration_outstanding <= 0))
                    ? 'Paid'
                    : 'Partially Paid';

                $invoice->update(['status' => $invoiceStatus]);

                if (! $locked->invoice_id) {
                    $locked->update(['invoice_id' => $invoice->id]);
                }
            }

            // Generate & store official Receipt PDF
            $receiptPdfPath = $this->storePaymentReceiptPdf($profile, $locked->fresh());
            $locked->update(['receipt_pdf_path' => $receiptPdfPath]);


            return $locked->fresh();
        });

        // Email receipt outside transaction so mail errors never roll back settlement
        $profile = $settled->profile;
        if ($profile && ! blank($profile->contact_email)) {
            try {
                Mail::to($profile->contact_email)->send(new PaymentReceiptMail(
                    profile: $profile,
                    amount: (float) $settled->amount,
                    paymentDate: (string) ($settled->payment_date?->toDateString() ?? now()->toDateString()),
                    paymentMethod: (string) ($settled->payment_method ?: 'Online Payment'),
                    reference: (string) ($settled->reference ?? ''),
                    receiptPdfPath: $settled->receipt_pdf_path,
                ));
            } catch (\Throwable $e) {
                Log::warning('Failed to email payment receipt', [
                    'payment_id' => $settled->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $settled;
    }

    /**
     * Used by Admin "Mark Paid" on an Invoice: creates the payment record, generates the Receipt PDF, and settles.
     */
    public function settleInvoiceDirectly(
        Invoice $invoice,
        ?int $adminUserId = null,
        string $paymentMethod = 'Invoice Settlement'
    ): BusinessPayment {
        $payment = BusinessPayment::create([
            'profile_id' => $invoice->profile_id,
            'invoice_id' => $invoice->id,
            'amount' => (float) $invoice->amount,
            'payment_method' => $paymentMethod,
            'gateway' => 'manual',
            'status' => 'pending_verification',
            'reference' => (string) ($invoice->invoice_number ?: ('INV-' . $invoice->id)),
            'reference_number' => (string) ($invoice->invoice_number ?: ('INV-' . $invoice->id)),
            'payment_date' => now()->toDateString(),
        ]);

        return $this->settleVerifiedPayment(
            payment: $payment,
            autoApprove: true,
            verifiedBy: $adminUserId ?? auth()->id(),
            channel: $paymentMethod,
        );
    }

    /**
     * Reject a pending manual payment and revert the invoice back to Unpaid.
     */
    public function rejectPayment(BusinessPayment $payment, string $reason, ?int $adminUserId = null): BusinessPayment
    {
        $rejected = DB::transaction(function () use ($payment, $reason, $adminUserId) {
            $payment->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'verified_by' => $adminUserId ?? auth()->id(),
                'verified_at' => now(),
            ]);

            if ($payment->invoice && $payment->invoice->status === 'Pending Verification') {
                $payment->invoice->update([
                    'status' => ((float) ($payment->profile?->total_paid ?? 0) + (float) ($payment->profile?->registration_fee_paid ?? 0)) > 0 ? 'Partially Paid' : 'Unpaid',
                ]);
            }

            return $payment->fresh();
        });

        $profile = $rejected->profile;
        if ($profile && filled($profile->contact_email)) {
            try {
                Mail::to($profile->contact_email)->send(new \App\Mail\PaymentRejectedMail($profile, $rejected));
            } catch (\Throwable $e) {
                Log::warning('Failed to send payment rejection email', ['payment_id' => $rejected->id, 'error' => $e->getMessage()]);
            }
        }

        return $rejected;
    }

    public function storePaymentReceiptPdf(BusinessProfile $profile, BusinessPayment $payment): string
    {
        $pdf = Pdf::loadView('pdfs.payment-receipt', [
            'profile' => $profile,
            'payment' => $payment,
        ])->setPaper('a4', 'portrait');

        // Private disk: receipts carry payer details, so they are served only through the
        // authorised download route, never as a guessable public /storage URL.
        $relativePath = 'receipts/profile-' . $profile->id . '-payment-' . $payment->id . '.pdf';
        Storage::disk('local')->put($relativePath, $pdf->output());

        return $relativePath;
    }
}
