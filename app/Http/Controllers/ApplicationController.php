<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnifiedApplicationRequest;
use App\Mail\InvoiceIssuedMail;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Services\ChamberContentService;
use App\Models\User;
use App\Services\BusinessDocumentService;
use App\Services\BusinessProfileFileService;
use App\Services\DocumentVerification\DocumentVerifier;
use App\Support\ApplicationRequirements;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function __construct(
        private BusinessProfileFileService $fileService,
        private BusinessDocumentService $documents,
    ) {
    }

    /**
     * Show the unified application form.
     */
    public function create(ChamberContentService $chamber): Response|\Symfony\Component\HttpFoundation\Response
    {
        // Members already have an account: they add businesses from the portal. Inertia::location
        // forces a full page load, since the Filament portal is not an Inertia page.
        if (auth()->check()) {
            return Inertia::location('/dashboard/my-businesses');
        }

        return Inertia::render('Application/Create', [
            'tiers' => $chamber->applicationTiers(),
            'membershipTypes' => MembershipTier::applicationClasses(),
            'registrationFee' => $chamber->registrationFee(),
            'requirements' => ApplicationRequirements::forFrontend(),
            'sectors' => array_keys(config('industries.sectors', [])),
        ]);
    }

    /**
     * Pre-submit document check: inspects the uploaded file immediately so applicants
     * see warnings (wrong type, expired certificate, TPIN/name mismatch) before submitting.
     */
    public function checkDocument(Request $request, DocumentVerifier $verifier): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'in:' . implode(',', array_keys(ApplicationRequirements::DOCUMENTS))],
            'file' => ['required', 'file', 'mimes:' . implode(',', ApplicationRequirements::MIMES), 'max:' . ApplicationRequirements::MAX_FILE_KB],
            'company_name' => ['nullable', 'string', 'max:255'],
            'tpin' => ['nullable', 'string', 'max:20'],
            'pacra_reg_no' => ['nullable', 'string', 'max:50'],
            'business_reg_number' => ['nullable', 'string', 'max:50'],
            'napsa_reg_number' => ['nullable', 'string', 'max:50'],
            'owner_director_name' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $validated['file'];
        $result = $verifier->verifyFile(
            $validated['document_type'],
            $file->getRealPath(),
            $file->getClientOriginalName(),
            [
                'company_name' => $validated['company_name'] ?? null,
                'tpin' => $validated['tpin'] ?? null,
                'pacra_reg_no' => $validated['pacra_reg_no'] ?? null,
                'business_reg_number' => $validated['business_reg_number'] ?? null,
                'napsa_reg_number' => $validated['napsa_reg_number'] ?? null,
                'owner_director_name' => $validated['owner_director_name'] ?? null,
            ],
        );

        return response()->json($result);
    }

    /**
     * Store a unified application (create user account and business profile).
     */
    public function store(UnifiedApplicationRequest $request): RedirectResponse
    {
        try {
            $validated = $request->validated();

            $createdUser = null;

            // Use transaction to ensure atomicity
            DB::transaction(function () use ($request, &$validated, &$createdUser) {
                // Create user account
                $user = User::create([
                    'name' => $validated['full_name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
                $createdUser = $user;

                // Handle logo file upload
                if ($request->hasFile('logo')) {
                    $validated['logo_url'] = $this->fileService->storeLogo($request->file('logo'));
                }

                if ($request->hasFile('proof_of_payment')) {
                    $validated['proof_of_payment_path'] = $request->file('proof_of_payment')->store('proof-payments', \App\Support\PrivateFiles::disk());
                }

                $documentUploads = $request->file('documents', []);

                // The primary contact is recorded as the business's owner / director contact.
                $validated['owner_director_name'] = $validated['full_name'];
                $validated['is_tourism'] = (bool) ($validated['is_tourism'] ?? false);
                if (blank($validated['registration_subtype'] ?? null)) {
                    $validated['registration_subtype'] = null;
                }

                unset(
                    $validated['logo'],
                    $validated['proof_of_payment'],
                    $validated['documents'],
                    $validated['password'],
                    $validated['password_confirmation'],
                    $validated['full_name'],
                    $validated['declaration_agreed'],
                    $validated['terms_agreed']
                );

                // Ensure business_activities is stored as an array
                if (isset($validated['business_activities']) && is_string($validated['business_activities'])) {
                    $decoded = json_decode($validated['business_activities'], true);
                    $validated['business_activities'] = is_array($decoded) ? $decoded : [$validated['business_activities']];
                }

                $tier = MembershipTier::forApplication(
                    $validated['member_category'] ?? null,
                    $validated['member_type'] ?? null,
                    isset($validated['number_of_employees']) ? (int) $validated['number_of_employees'] : null,
                );
                $annualFee = $tier?->firstYearFee() ?? 0.0;
                $registrationFee = app(ChamberContentService::class)->registrationFee();
                $validated['annual_fee'] = $annualFee;
                $validated['registration_fee'] = $registrationFee;
                $validated['registration_fee_paid'] = 0;
                $validated['membership_tier_id'] = $tier?->id;
                $validated['membership_class'] = $tier?->class ?? MembershipTier::CLASS_CHAMBER;
                $validated['standing'] = BusinessProfile::STANDING_PENDING;
                if ($tier) {
                    $validated['member_type'] = $tier->class_label;
                    $validated['member_category'] = $tier->option_label;
                }
                $validated['total_paid'] = 0;
                $validated['is_active'] = false;
                $validated['status'] = 'pending';
                $validated['social_links'] = $this->sanitizeSocialLinks(
                    $validated['social_links'] ?? $request->input('social_links', [])
                );

                // Create the business profile linked to the newly created user
                $profile = BusinessProfile::create(array_merge($validated, [
                    'user_id' => $user->id,
                ]));

                $this->documents->storeUploads($profile, $documentUploads);

                $invoiceNumber = $this->generateInvoiceNumber();
                $invoice = Invoice::create([
                    'profile_id' => $profile->id,
                    'amount' => $annualFee + $registrationFee,
                    'status' => 'Unpaid',
                    'invoice_number' => $invoiceNumber,
                    'due_date' => now()->addDays(30)->toDateString(),
                ]);

                MembershipSubscription::openFor($profile, (int) now()->year, $invoice, $annualFee);

                try {
                    $invoicePdfPath = $this->storePremiumInvoicePdf($profile->fresh(), $invoiceNumber, $annualFee, $registrationFee);
                    $profile->update([
                        'invoice_pdf_path' => $invoicePdfPath,
                    ]);
                } catch (\Throwable $exception) {
                    \Log::warning('Failed to store initial invoice PDF', [
                        'profile_id' => $profile->id,
                        'invoice_id' => $invoice->id,
                        'error' => $exception->getMessage(),
                    ]);
                }

                if (!blank($profile->contact_email)) {
                    try {
                        Mail::to($profile->contact_email)->send(new InvoiceIssuedMail($profile->fresh(), $invoice));
                    } catch (\Throwable $exception) {
                        \Log::warning('Failed to send initial invoice email', [
                            'profile_id' => $profile->id,
                            'invoice_id' => $invoice->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

            if ($createdUser instanceof User) {
                try {
                    $createdUser->sendEmailVerificationNotification();
                } catch (\Throwable $exception) {
                    \Log::warning('Failed to send email verification link after application', [
                        'user_id' => $createdUser->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }

            return redirect()->route('login')
                ->with('success', 'Application submitted successfully! Please check your inbox to verify your email address, then log in to access your Member Portal.');
        } catch (\Throwable $e) {
            \Log::error('Error creating unified application: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Failed to submit application: ' . $e->getMessage());
        }
    }

    /**
     * Generate a unique invoice number.
     */
    private function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'INV-' . $year . '-';
        $nextSequence = 1;

        $lastInvoiceNumber = Invoice::query()
            ->where('invoice_number', 'like', $prefix . '%')
            ->latest('id')
            ->value('invoice_number');

        if ($lastInvoiceNumber && preg_match('/^INV-' . $year . '-(\d{3})$/', $lastInvoiceNumber, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (Invoice::where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Store premium invoice as PDF.
     */
    private function storePremiumInvoicePdf(BusinessProfile $profile, string $invoiceNumber, float $annualFee, float $registrationFee = 0): string
    {
        $pdf = Pdf::loadView('pdfs.premium-invoice', [
            'profile' => $profile,
            'invoiceNumber' => $invoiceNumber,
            'invoiceDate' => now(),
            'annualFee' => $annualFee,
            'registrationFee' => $registrationFee,
            'minimumToActivate' => $registrationFee + $annualFee * 0.5,
        ])->setPaper('a4', 'portrait');

        $relativePath = 'invoices/profile-' . $profile->id . '-' . now()->format('YmdHis') . '.pdf';
        Storage::disk('public')->put($relativePath, $pdf->output());

        return $relativePath;
    }

    /**
     * Sanitize social links.
     */
    private function sanitizeSocialLinks(?array $links): array
    {
        if (!$links) {
            return [];
        }

        $sanitized = [];
        $allowed = ['linkedin', 'facebook', 'x', 'instagram', 'whatsapp'];

        foreach ($links as $platform => $url) {
            if (in_array($platform, $allowed) && !blank($url)) {
                $sanitized[$platform] = filter_var($url, FILTER_SANITIZE_URL);
            }
        }

        return $sanitized;
    }
}
