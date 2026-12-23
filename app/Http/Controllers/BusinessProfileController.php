<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessProfileRequest;
use App\Http\Requests\UpdateBusinessProfileRequest;
use App\Mail\InvoiceIssuedMail;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Services\BusinessDocumentService;
use App\Services\BusinessProfileFileService;
use App\Support\ApplicationRequirements;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BusinessProfileController extends Controller
{
    private BusinessProfileFileService $fileService;

    public function __construct(BusinessProfileFileService $fileService)
    {
        $this->fileService = $fileService;
    }

    /**
     * Inline document upload / replacement from the Business Profile Documents card.
     * Automatically runs DocumentVerifier and returns the verification result as JSON.
     */
    public function uploadDocument(Request $request, BusinessProfile $profile, BusinessDocumentService $documents): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($profile->user_id === $user->id || Gate::forUser($user)->allows('manage_members')),
            403
        );

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'in:' . implode(',', array_keys(ApplicationRequirements::DOCUMENTS))],
            'file' => ['required', 'file', 'mimes:' . implode(',', ApplicationRequirements::MIMES), 'max:' . ApplicationRequirements::MAX_FILE_KB],
        ]);

        $type = $validated['document_type'];

        if (! ApplicationRequirements::isMultiple($type)) {
            $profile->documents()->where('document_type', $type)->delete();
        } else {
            $count = $profile->documents()->where('document_type', $type)->count();
            if ($count >= ApplicationRequirements::MAX_FILES) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Maximum of ' . ApplicationRequirements::MAX_FILES . ' files reached for this document type.',
                ], 422);
            }
        }

        $doc = $documents->storeFile($profile, $type, $validated['file']);
        $profile->refresh()->syncListing();

        return response()->json([
            'ok' => true,
            'document' => [
                'id' => $doc->id,
                'label' => $doc->label,
                'url' => $doc->url,
                'check_status' => $doc->check_status,
                'check_label' => $doc->check_label,
                'check_notes' => $doc->check_notes ?? [],
                'expires_at' => $doc->expires_at?->format('d M Y'),
            ],
        ]);
    }

    /**
     * Display a listing of approved business profiles in the directory.
     */
    public function index(): Response
    {
        $profiles = BusinessProfile::with('membershipTier')
            ->where('is_active', true)
            ->orderByRaw("COALESCE((SELECT CASE directory_placement WHEN 'anchor' THEN 1 WHEN 'featured' THEN 2 WHEN 'partner' THEN 3 ELSE 4 END FROM membership_tiers WHERE membership_tiers.id = business_profiles.membership_tier_id), 4)")
            ->orderBy('company_name', 'asc')
            ->get();

        return Inertia::render('BusinessProfile/Index', [
            'profiles' => $profiles,
        ]);
    }

    /**
     * Show the form for creating a new business profile.
     */
    public function create(): Response|RedirectResponse
    {
        if (! BusinessProfile::canAddProfile(auth()->id())) {
            $limit = BusinessProfile::profileLimitFor(auth()->id());

            return redirect()->route('dashboard')
                ->with('error', "Your membership tier allows {$limit} business " . str('profile')->plural($limit) . '.');
        }

        return Inertia::render('BusinessProfile/Create');
    }

    /**
     * Store a newly created business profile in database.
     */
    public function store(StoreBusinessProfileRequest $request): RedirectResponse
    {
        if (! BusinessProfile::canAddProfile(auth()->id())) {
            $limit = BusinessProfile::profileLimitFor(auth()->id());

            return redirect()->route('dashboard')
                ->with('error', "Your membership tier allows {$limit} business " . str('profile')->plural($limit) . '.');
        }

        try {
            $validated = $request->validated();

            // Use transaction to ensure atomicity
            DB::transaction(function () use ($request, &$validated) {
                // Handle logo file upload
                if ($request->hasFile('logo')) {
                    $validated['logo_url'] = $this->fileService->storeLogo($request->file('logo'));
                }

                if ($request->hasFile('proof_of_payment')) {
                    $validated['proof_of_payment_path'] = $request->file('proof_of_payment')->store('proof-payments', \App\Support\PrivateFiles::disk());
                }

                // Handle document uploads (same as unified application)
                $documentPaths = [];
                foreach (['certificate_of_incorporation', 'tpin_certificate', 'zra_tax_clearance', 'napsa_certificate', 'wcfcb_certificate', 'company_profile'] as $doc) {
                    if ($request->hasFile($doc)) {
                        $documentPaths[$doc] = $request->file($doc)->store('documents', \App\Support\PrivateFiles::disk());
                    }
                }
                if (!empty($documentPaths)) {
                    $validated['document_paths'] = json_encode($documentPaths);
                }

                unset(
                    $validated['logo'],
                    $validated['proof_of_payment'],
                    $validated['declaration_agreed'],
                    $validated['terms_agreed'],
                );

                $annualFee = $this->resolveAnnualFee($validated['member_category'] ?? null, $validated['member_type'] ?? null);
                $validated['annual_fee'] = $annualFee;
                $validated['total_paid'] = 0;
                $validated['is_active'] = false;
                $validated['social_links'] = $this->sanitizeSocialLinks(
                    $validated['social_links'] ?? $request->input('social_links', [])
                );

                // Create the profile linked to the currently logged-in user
                $profile = BusinessProfile::create(array_merge($validated, [
                    'user_id' => $request->user()->id,
                ]));

                $invoiceNumber = $this->generateInvoiceNumber();
                $invoice = Invoice::create([
                    'profile_id' => $profile->id,
                    'amount' => $annualFee,
                    'status' => 'Unpaid',
                    'invoice_number' => $invoiceNumber,
                    'due_date' => now()->addDays(30)->toDateString(),
                ]);

                $invoicePdfPath = $this->storePremiumInvoicePdf($profile->fresh(), $invoiceNumber, $annualFee);
                $profile->update([
                    'invoice_pdf_path' => $invoicePdfPath,
                ]);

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

            return redirect()->route('dashboard')
                ->with('success', 'Business profile created successfully! Your profile is now pending approval.');
        } catch (\Exception $e) {
            \Log::error('Error creating business profile: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Failed to create business profile. Please try again.');
        }
    }

    /**
     * Display the form for editing the authenticated user's business profile.
     */
    public function edit(): Response|RedirectResponse
    {
        $profile = auth()->user()->businessProfile;

        if (!$profile) {
            return redirect()->route('profile.business.create')
                ->with('error', 'Business profile not found. Please create one first.');
        }

        return Inertia::render('BusinessProfile/Edit', [
            'businessProfile' => $profile,
        ]);
    }

    /**
     * Update the authenticated user's business profile in database.
     */
    public function update(UpdateBusinessProfileRequest $request): RedirectResponse
    {
        try {
            $profile = auth()->user()->businessProfile;

            if (!$profile) {
                return redirect()->route('profile.business.create')
                    ->with('error', 'Business profile not found.');
            }

            // Authorize the user can update this profile
            $this->authorize('update', $profile);

            $validated = $request->validated();

            // Use transaction to ensure atomicity
            DB::transaction(function () use ($request, $profile, &$validated) {
                // Handle logo file upload
                if ($request->hasFile('logo')) {
                    $validated['logo_url'] = $this->fileService->replaceLogo(
                        $request->file('logo'),
                        $profile->logo_url
                    );
                }

                if ($request->hasFile('proof_of_payment')) {
                    if (!empty($profile->proof_of_payment_path)) {
                        \App\Support\PrivateFiles::storage()->delete($profile->proof_of_payment_path);
                        Storage::disk('public')->delete($profile->proof_of_payment_path);
                    }

                    $validated['proof_of_payment_path'] = $request->file('proof_of_payment')->store('proof-payments', \App\Support\PrivateFiles::disk());
                }

                unset($validated['logo'], $validated['proof_of_payment']);

                $validated['social_links'] = $this->sanitizeSocialLinks(
                    $validated['social_links'] ?? $request->input('social_links', [])
                );

                $profile->update($validated);
            });

            return redirect()->route('dashboard')
                ->with('success', 'Business profile updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Error updating business profile: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Failed to update business profile. Please try again.');
        }
    }

    /**
     * Display a single business profile (public view).
     */
    public function show(BusinessProfile $profile): Response
    {
        // Only allow viewing approved profiles publicly, or if user is admin/owner
        if (!$profile->is_active && auth()->id() !== $profile->user_id && !auth()->user()?->is_admin) {
            abort(403, 'This profile is not publicly available.');
        }

        // Public page: send only what is shown, never fees, file paths, approval notes or the owner account.
        $activities = $profile->business_activities;
        if (is_string($activities)) {
            $activities = json_decode($activities, true) ?: [$activities];
        }

        return Inertia::render('BusinessProfile/Show', [
            'seo' => \App\Support\Seo::business($profile),
            'businessProfile' => [
                'id' => $profile->id,
                'slug' => $profile->slug,
                'company_name' => $profile->company_name,
                'logo_url' => $profile->logo_url,
                'industry_sector' => $profile->industry_sector,
                'member_type' => $profile->member_type,
                'member_category' => $profile->member_category,
                'business_activities' => array_values(array_filter((array) $activities)),
                'short_description' => $profile->short_description,
                'description' => $profile->description,
                'contact_email' => $profile->contact_email,
                'phone' => $profile->phone,
                'address' => $profile->address,
                'website_url' => $profile->website_url,
                'social_links' => collect((array) $profile->social_links)
                    ->filter(fn ($url) => is_string($url) && preg_match('#^https?://#i', $url))
                    ->all(),
                'pacra_reg_no' => $profile->pacra_reg_no,
                'is_listed' => (bool) $profile->is_active,
                'member_since' => $profile->created_at?->format('F Y'),
            ],
        ]);
    }

    /**
     * Soft delete the authenticated user's business profile.
     */
    public function destroy(): RedirectResponse
    {
        try {
            $profile = auth()->user()->businessProfile;

            if (!$profile) {
                return back()->with('error', 'Business profile not found.');
            }

            // Authorize the user can delete this profile
            $this->authorize('delete', $profile);

            // Soft delete the profile
            $profile->delete();

            return redirect()->route('dashboard')
                ->with('success', 'Business profile has been deleted. You can recover it from your account settings.');
        } catch (\Exception $e) {
            \Log::error('Error deleting business profile: ' . $e->getMessage());

            return back()
                ->with('error', 'Failed to delete business profile. Please try again.');
        }
    }

    public function downloadMemberCertificate(BusinessProfile $profile)
    {
        if (auth()->id() !== $profile->user_id) {
            abort(403);
        }

        if ($profile->status !== 'approved') {
            return back()->with('error', 'Certificates can only be downloaded for approved members.');
        }

        $validUntil = $profile->subscription_expiry ?? now()->addYear();

        $pdf = Pdf::loadView('emails.certificate', [
            'profile' => $profile,
            'validUntil' => $validUntil,
            'issueDate' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('membership-certificate-' . $profile->id . '.pdf');
    }

    public function downloadInvoice(BusinessProfile $profile)
    {
        if (auth()->id() !== $profile->user_id && !auth()->user()?->is_admin) {
            abort(403);
        }

        if (!$profile->invoice_pdf_path || !Storage::disk('public')->exists($profile->invoice_pdf_path)) {
            $latestInvoice = Invoice::where('profile_id', $profile->id)->latest('id')->first();
            $annualFee = (float) ($latestInvoice?->amount ?? $profile->annual_fee ?? 0);

            if (!$latestInvoice && $annualFee <= 0) {
                return back()->with('error', 'Invoice file not found.');
            }

            $invoiceNumber = $latestInvoice?->invoice_number ?: $this->generateInvoiceNumber();
            $invoicePdfPath = $this->storePremiumInvoicePdf($profile, $invoiceNumber, $annualFee);
            $profile->update(['invoice_pdf_path' => $invoicePdfPath]);
        }

        return Storage::disk('public')->download(
            $profile->invoice_pdf_path,
            'invoice-' . $profile->id . '.pdf'
        );
    }

    public function downloadReceipt(BusinessPayment $payment)
    {
        $profile = $payment->profile;
        if (!$profile || (auth()->id() !== $profile->user_id && !auth()->user()?->is_admin)) {
            abort(403);
        }

        if ($payment->status !== 'verified') {
            abort(404);
        }

        // Rebuild a missing receipt from the approved payment instead of failing.
        if (! $disk = $payment->receiptDisk()) {
            $payment->update(['receipt_pdf_path' => app(\App\Services\PaymentSettlementService::class)->storePaymentReceiptPdf($profile, $payment)]);
            $disk = 'local';
        }

        return Storage::disk($disk)->download(
            $payment->receipt_pdf_path,
            $payment->receipt_number . '.pdf'
        );
    }

    private function resolveAnnualFee(?string $memberCategory, ?string $memberType): float
    {
        return (float) (\App\Models\MembershipTier::forApplication($memberCategory, $memberType)?->annual_fee ?? 0);
    }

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

    private function storePremiumInvoicePdf(BusinessProfile $profile, string $invoiceNumber, float $annualFee): string
    {
        $pdf = Pdf::loadView('pdfs.premium-invoice', [
            'profile' => $profile,
            'invoiceNumber' => $invoiceNumber,
            'invoiceDate' => now(),
            'annualFee' => $annualFee,
            'minimumToActivate' => $annualFee * 0.5,
        ])->setPaper('a4', 'portrait');

        $relativePath = 'invoices/profile-' . $profile->id . '-' . now()->format('YmdHis') . '.pdf';
        Storage::disk('public')->put($relativePath, $pdf->output());

        return $relativePath;
    }

    private function sanitizeSocialLinks(mixed $input): ?array
    {
        if (!is_array($input)) {
            return null;
        }

        $allowedKeys = ['linkedin', 'facebook', 'x', 'instagram', 'whatsapp'];
        $sanitized = [];

        foreach ($allowedKeys as $key) {
            $url = trim((string) ($input[$key] ?? ''));
            if ($url === '') {
                continue;
            }

            if (!preg_match('/^https?:\/\//i', $url)) {
                $url = 'https://' . $url;
            }

            if (filter_var($url, FILTER_VALIDATE_URL)) {
                $sanitized[$key] = $url;
            }
        }

        return !empty($sanitized) ? $sanitized : null;
    }
}