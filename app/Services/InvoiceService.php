<?php

namespace App\Services;

use App\Mail\InvoiceIssuedMail;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Issues membership invoices (number, PDF, email).
 */
class InvoiceService
{
    public function issue(BusinessProfile $profile, float $amount, ?\Carbon\CarbonInterface $dueDate = null, bool $email = true): Invoice
    {
        $invoice = Invoice::create([
            'profile_id' => $profile->id,
            'amount' => $amount,
            'status' => 'Unpaid',
            'invoice_number' => $this->nextInvoiceNumber(),
            'due_date' => ($dueDate ?? now()->addDays(30))->toDateString(),
        ]);

        try {
            $pdf = Pdf::loadView('pdfs.premium-invoice', [
                'profile' => $profile,
                'invoiceNumber' => $invoice->invoice_number,
                'invoiceDate' => now(),
                'annualFee' => $amount,
                'minimumToActivate' => $amount * 0.5,
            ])->setPaper('a4', 'portrait');

            $path = 'invoices/profile-' . $profile->id . '-' . now()->format('YmdHis') . '.pdf';
            Storage::disk('public')->put($path, $pdf->output());
            $profile->forceFill(['invoice_pdf_path' => $path])->saveQuietly();
        } catch (\Throwable $e) {
            Log::warning('Failed to render invoice PDF', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
        }

        if ($email && ! blank($profile->contact_email)) {
            try {
                Mail::to($profile->contact_email)->send(new InvoiceIssuedMail($profile->fresh(), $invoice));
            } catch (\Throwable $e) {
                Log::warning('Failed to send invoice email', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
            }
        }

        return $invoice;
    }

    public function renderInvoicePdf(BusinessProfile $profile, ?Invoice $invoice = null, ?float $overrideAmount = null): string
    {
        $invoice ??= $profile->invoices()->latest('id')->first();
        $amount = $overrideAmount ?? (float) ($invoice?->amount ?? $profile->annual_fee ?? 0);
        $invoiceNumber = $invoice?->invoice_number ?? ('INV-' . now()->format('Y') . '-' . str_pad((string) $profile->id, 3, '0', STR_PAD_LEFT));
        $invoiceDate = $invoice?->created_at ?? now();

        return Pdf::loadView('pdfs.premium-invoice', [
            'profile' => $profile,
            'invoiceNumber' => $invoiceNumber,
            'invoiceDate' => $invoiceDate,
            'annualFee' => $amount,
            'minimumToActivate' => $amount * 0.5,
        ])->setPaper('a4', 'portrait')->output();
    }

    public function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'INV-' . $year . '-';
        $next = 1;

        $last = Invoice::query()->where('invoice_number', 'like', $prefix . '%')->latest('id')->value('invoice_number');
        if ($last && preg_match('/^INV-' . $year . '-(\d+)$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $next++;
        } while (Invoice::where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
