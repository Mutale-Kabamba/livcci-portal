<?php

namespace App\Http\Controllers;

use App\Events\PaymentThresholdReached;
use App\Mail\InvoiceIssuedMail;
use App\Mail\PaymentReceiptMail;
use App\Mail\WelcomeApprovedMember;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Application;
use App\Services\ChamberContentService;
use Inertia\Inertia;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\User;

class AdminController extends Controller
{
    public function accounts()
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'is_admin', 'role', 'email_verified_at', 'created_at'])
            ->latest()
            ->get();

        return Inertia::render('Admin/Accounts', [
            'users' => $users,
        ]);
    }

    public function updateAccountRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'is_admin' => 'required|boolean',
            'role' => 'nullable|in:super_admin,treasurer,finance,finance_officer,media,media_officer,media_communication,secretariat',
        ]);

        if ((int) $user->id === (int) auth()->id() && !$validated['is_admin']) {
            return back()->with('error', 'You cannot remove your own admin access.');
        }

        if ($user->is_admin && !$validated['is_admin']) {
            $adminCount = User::where('is_admin', true)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'At least one admin account must remain.');
            }
        }

        $role = $validated['role'] ?? $user->role;

        if ($validated['is_admin'] && blank($role)) {
            $role = 'secretariat';
        }

        User::whereKey($user->id)->update([
            'is_admin' => $validated['is_admin'],
            'role' => $role,
        ]);

        return back()->with('message', 'Account role updated successfully.');
    }

    public function deleteAccount(User $user)
    {
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'You cannot delete your own account from this page.');
        }

        if ($user->is_admin) {
            $adminCount = User::where('is_admin', true)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'At least one admin account must remain.');
            }
        }

        $user->delete();

        return back()->with('message', 'Account deleted successfully.');
    }

    public function dashboard()
    {
        $user = auth()->user();
        $canManageFinance = $user?->can('manage_finance') ?? false;
        $canManageMembers = $user?->can('manage_members') ?? false;

        $profiles = BusinessProfile::with([
                'user',
                'payments' => fn ($query) => $query->latest('payment_date')->latest('id'),
            ])
            ->latest()
            ->get()
            ->map(function (BusinessProfile $profile) {
                $effectiveType = $profile->membership_type ?: $profile->member_type;
                $annualFee = (float) ($profile->annual_fee ?? 0);
                if ($annualFee <= 0 && $effectiveType) {
                    $annualFee = $this->resolveMembershipAmount((string) $effectiveType);
                }
                $amountPaid = (float) ($profile->total_paid ?? 0);
                if ($amountPaid <= 0) {
                    $amountPaid = (float) $profile->payments->where('status', 'verified')->sum('amount');
                }
                $percentage = $annualFee > 0 ? round(($amountPaid / $annualFee) * 100, 2) : 0;

                $profile->setAttribute('annual_fee', $annualFee);
                $profile->setAttribute('amount_paid', $amountPaid);
                $profile->setAttribute('payment_percentage', $percentage);

                return $profile;
            });

        $profilesForView = $profiles;

        if (!$canManageMembers && !$canManageFinance) {
            // Content-focused roles should not receive TPIN/PACRA or payment-sensitive fields.
            $profilesForView = $profiles->map(function (BusinessProfile $profile) {
                return [
                    'id' => $profile->id,
                    'company_name' => $profile->company_name,
                    'status' => $profile->status,
                    'member_category' => $profile->member_category,
                    'industry_sector' => $profile->industry_sector,
                ];
            });
        }

        $events = ChamberEvent::latest()->get();
        $invoices = $canManageFinance
            ? Invoice::with('businessProfile:id,company_name,membership_id,membership_type')->latest()->get()
            : collect();
        $siteContents = SiteContent::orderBy('page')->orderBy('section')->get();
        $strategicPlan = $this->getStrategicPlanProgress();

        $totalExpectedRevenue = $profiles->sum(function (BusinessProfile $profile): int {
            if ((float) ($profile->annual_fee ?? 0) > 0) {
                return (float) $profile->annual_fee;
            }

            if ($profile->membership_type) {
                return $this->resolveMembershipAmount($profile->membership_type);
            }

            return 0;
        });

        $totalActualRevenue = (float) Invoice::query()
            ->where('status', 'Paid')
            ->sum('amount');

        $collectionPercentage = $totalExpectedRevenue > 0
            ? round(($totalActualRevenue / $totalExpectedRevenue) * 100, 2)
            : 0;

        $revenueCollectedToday = (float) BusinessPayment::query()
            ->where('status', 'verified')
            ->whereDate('payment_date', now()->toDateString())
            ->sum('amount');

        $totalOutstandingReceivables = (float) BusinessProfile::query()
            ->get(['annual_fee', 'total_paid'])
            ->sum(function (BusinessProfile $profile) {
                return max(0, (float) ($profile->annual_fee ?? 0) - (float) ($profile->total_paid ?? 0));
            });

        $activationPipeline = BusinessProfile::query()
            ->where('total_paid', '>', 0)
            ->whereRaw('annual_fee > 0')
            ->whereRaw('(total_paid / annual_fee) < 0.5')
            ->count();

        $sectorStats = BusinessProfile::query()
            ->where('status', 'approved')
            ->selectRaw('industry_sector as sector, COUNT(*) as count')
            ->whereNotNull('industry_sector')
            ->groupBy('industry_sector')
            ->orderByDesc('count')
            ->get();

        $financialHealth = [
            'totalExpectedRevenue' => $totalExpectedRevenue,
            'totalActualRevenue' => $totalActualRevenue,
            'collectionPercentage' => $collectionPercentage,
            'revenueCollectedToday' => $revenueCollectedToday,
            'totalOutstandingReceivables' => $totalOutstandingReceivables,
            'activationPipeline' => $activationPipeline,
        ];

        if (!$canManageFinance) {
            $financialHealth = [
                'totalExpectedRevenue' => 0,
                'totalActualRevenue' => 0,
                'collectionPercentage' => 0,
                'revenueCollectedToday' => 0,
                'totalOutstandingReceivables' => 0,
                'activationPipeline' => 0,
            ];
        }

        return Inertia::render('Admin/Dashboard', [
            'profiles' => $profilesForView,
            'events' => $events,
            'invoices' => $invoices,
            'siteContents' => $siteContents,
            'strategicPlan' => $strategicPlan,
            'financialHealth' => $financialHealth,
            'sectorStats' => $sectorStats,
            'flash' => [
                'message' => session('message')
            ]
        ]);
    }

    public function saveStrategicPlan(Request $request)
    {
        $validated = $request->validate([
            'goal_1' => 'required|integer|min:0|max:100',
            'goal_2' => 'required|integer|min:0|max:100',
            'goal_3' => 'required|integer|min:0|max:100',
            'goal_4' => 'required|integer|min:0|max:100',
            'goal_5' => 'required|integer|min:0|max:100',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => 'strategic_plan_' . $key],
                ['value' => (string) $value]
            );
        }

        return back()->with('message', 'Strategic plan progress saved successfully.');
    }

    public function upsertSiteContent(Request $request)
    {
        $validated = $request->validate([
            'page' => 'required|string|max:100',
            'section' => 'required|string|max:100',
            'content' => 'required|array',
        ]);

        if ($validated['page'] === 'leadership' && $validated['section'] === 'board_members') {
            $leadership = $request->validate([
                'content' => 'required|array|min:1',
                'content.*.name' => 'required|string|max:120',
                'content.*.position' => 'required|string|max:120',
                'content.*.gender' => 'required|in:male,female',
                'content.*.contact' => 'nullable|array',
                'content.*.contact.phone' => 'nullable|string|max:40',
                'content.*.contact.whatsapp' => 'nullable|string|max:120',
                'content.*.contact.facebook' => 'nullable|url|max:255',
                'content.*.contact.linkedin' => 'nullable|url|max:255',
            ]);

            $validated['content'] = collect($leadership['content'])
                ->map(function (array $member) {
                    $contact = $member['contact'] ?? [];

                    return [
                        'name' => trim((string) ($member['name'] ?? '')),
                        'position' => trim((string) ($member['position'] ?? '')),
                        'gender' => ($member['gender'] ?? 'male') === 'female' ? 'female' : 'male',
                        'contact' => [
                            'phone' => trim((string) ($contact['phone'] ?? '')),
                            'whatsapp' => trim((string) ($contact['whatsapp'] ?? '')),
                            'facebook' => trim((string) ($contact['facebook'] ?? '')),
                            'linkedin' => trim((string) ($contact['linkedin'] ?? '')),
                        ],
                    ];
                })
                ->values()
                ->all();
        }

        SiteContent::updateOrCreate(
            [
                'page' => $validated['page'],
                'section' => $validated['section'],
            ],
            [
                'content' => $validated['content'],
            ]
        );

        return back()->with('message', 'Frontend content saved successfully.');
    }

    public function deleteSiteContent(SiteContent $content)
    {
        $content->delete();

        return back()->with('message', 'Frontend content deleted successfully.');
    }

    // 1. Logic to Update Status (Approve, Deactivate, Suspend)
    public function updateMemberStatus(Request $request, BusinessProfile $profile) 
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,approved,suspended,deactivated'
            ]);

            $oldStatus = $profile->status;
            $newStatus = $validated['status'];

            if ($newStatus === 'approved') {
                // "Approve" confirms the business details (level 1). The business is listed, and welcomed by
                // email, only once payment is also approved (BusinessProfile::syncListing).
                app(\App\Services\BusinessVerificationService::class)->approve($profile, $request->user());
            } else {
                $profile->update(['status' => $newStatus]);
                $profile->syncListing();
            }
            $profile->refresh();

            // Log the status change for audit trail
            \Log::info('Business profile status updated', [
                'profile_id' => $profile->id,
                'company_name' => $profile->company_name,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'admin_id' => auth()->id(),
                'timestamp' => now()
            ]);

            return back()->with('success', "Member status updated from '{$oldStatus}' to '{$newStatus}'.");
        } catch (\Exception $e) {
            \Log::error('Error updating member status: ' . $e->getMessage());
            return back()->with('error', 'Failed to update member status. Please try again.');
        }
    }

    // 2. Logic to Delete a Member (Hard delete - permanent removal)
    public function deleteMember(BusinessProfile $profile)
    {
        try {
            $companyName = $profile->company_name;
            $profileId = $profile->id;
            $userId = $profile->user_id;

            // Hard delete the profile (permanent removal)
            $profile->forceDelete();

            // Log the deletion for audit trail
            \Log::warning('Business profile permanently deleted', [
                'profile_id' => $profileId,
                'company_name' => $companyName,
                'user_id' => $userId,
                'admin_id' => auth()->id(),
                'timestamp' => now()
            ]);

            return back()->with('success', "Member profile '{$companyName}' has been permanently deleted.");
        } catch (\Exception $e) {
            \Log::error('Error deleting member profile: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete member profile. Please try again.');
        }
    }

    public function downloadCertificate(BusinessProfile $profile)
    {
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

    public function generateInvoice(BusinessProfile $profile)
    {
        if (!$profile->membership_type) {
            return back()->with('error', 'Membership type is required before generating an invoice.');
        }

        $amount = $this->resolveMembershipAmount($profile->membership_type);

        $invoice = Invoice::create([
            'profile_id' => $profile->id,
            'amount' => $amount,
            'status' => 'Unpaid',
            'invoice_number' => $this->generateInvoiceNumber(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        // New cycle: reset paid amount against latest annual fee and re-evaluate active status.
        $profile->update([
            'annual_fee' => $amount,
            'total_paid' => 0,
        ]);
        $profile->reevaluateFinancialHealth();

        $this->sendInvoiceEmail($profile, $invoice);

        return back()->with('message', 'Invoice generated successfully.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'profile_id' => 'required|exists:business_profiles,id',
        ]);

        $profile = BusinessProfile::query()
            ->select(['id', 'membership_type'])
            ->findOrFail($validated['profile_id']);

        if (!$profile->membership_type) {
            return back()->with('error', 'Membership type is required before generating an invoice.');
        }

        $amount = $this->resolveMembershipAmount($profile->membership_type);

        $invoice = Invoice::create([
            'profile_id' => $profile->id,
            'amount' => $amount,
            'status' => 'Unpaid',
            'invoice_number' => $this->generateInvoiceNumber(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        // New cycle: reset paid amount against latest annual fee and re-evaluate active status.
        $profile->update([
            'annual_fee' => $amount,
            'total_paid' => 0,
        ]);
        $profile->reevaluateFinancialHealth();

        $this->sendInvoiceEmail($profile, $invoice);

        return back()->with('message', 'Invoice generated successfully.');
    }

    public function markAsPaid(Invoice $invoice)
    {
        if ($invoice->status === 'Paid') {
            return back()->with('message', 'Invoice is already marked as paid.');
        }

        $today = now()->toDateString();
        $profile = $invoice->profile;
        $wasActive = (bool) $profile->is_active;

        $invoice->update([
            'status' => 'Paid',
        ]);

        $profile->update([
            'annual_fee' => $profile->annual_fee > 0 ? $profile->annual_fee : $invoice->amount,
            'total_paid' => (float) ($profile->total_paid ?? 0) + (float) $invoice->amount,
            'last_payment_date' => $today,
            'subscription_expiry' => now()->addYear()->toDateString(),
        ]);

        $profile->refresh();
        $profile->reevaluateFinancialHealth();

        if (!$wasActive && $profile->fresh()->is_active) {
            event(new PaymentThresholdReached(
                $profile->fresh(),
                $profile->fresh()->payment_percentage,
                (float) ($profile->fresh()->total_paid ?? 0),
                (float) ($profile->fresh()->annual_fee ?? 0),
            ));
        }

        $this->sendPaymentReceiptEmail(
            $profile->fresh(),
            (float) $invoice->amount,
            $today,
            'Invoice Settlement',
            (string) $invoice->invoice_number,
            null,
        );

        return back()->with('message', 'Invoice marked as paid and membership updated.');
    }

    public function recordPayment(Request $request, BusinessProfile $profile)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Airtel Money,Bank Transfer',
            'reference' => 'nullable|string|max:255',
            'payment_date' => 'required|date',
        ]);

        $wasActive = (bool) $profile->is_active;

        $payment = BusinessPayment::create([
            'profile_id' => $profile->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'reference_number' => $validated['reference'] ?? null,
            'payment_date' => $validated['payment_date'],
        ]);

        $receiptPdfPath = $this->storePaymentReceiptPdf($profile->fresh(), $payment);
        $payment->update(['receipt_pdf_path' => $receiptPdfPath]);

        $effectiveType = $profile->membership_type ?: $profile->member_type;
        $annualFee = (float) ($profile->annual_fee ?? 0);
        if ($annualFee <= 0 && $effectiveType) {
            $annualFee = $this->resolveMembershipAmount((string) $effectiveType);
        }

        $profile->update([
            'annual_fee' => $annualFee,
            'total_paid' => (float) ($profile->total_paid ?? 0) + (float) $validated['amount'],
            'last_payment_date' => $validated['payment_date'],
        ]);

        $profile->refresh();
        $profile->reevaluateFinancialHealth();
        $profile->refresh();

        if (!$wasActive && $profile->is_active) {
            event(new PaymentThresholdReached(
                $profile,
                $profile->payment_percentage,
                (float) ($profile->total_paid ?? 0),
                (float) ($profile->annual_fee ?? 0),
            ));
        }

        $this->sendPaymentReceiptEmail(
            $profile,
            (float) $validated['amount'],
            (string) $validated['payment_date'],
            (string) $validated['payment_method'],
            $validated['reference'] ?? null,
            $receiptPdfPath,
        );

        return back()->with('message', 'Payment recorded successfully.');
    }

    private function sendInvoiceEmail(BusinessProfile $profile, Invoice $invoice): void
    {
        if (blank($profile->contact_email)) {
            return;
        }

        try {
            Mail::to($profile->contact_email)->send(new InvoiceIssuedMail($profile, $invoice));
        } catch (\Throwable $exception) {
            \Log::warning('Failed to send invoice email', [
                'profile_id' => $profile->id,
                'invoice_id' => $invoice->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function sendPaymentReceiptEmail(
        BusinessProfile $profile,
        float $amount,
        string $paymentDate,
        string $paymentMethod,
        ?string $reference,
        ?string $receiptPdfPath,
    ): void {
        if (blank($profile->contact_email)) {
            return;
        }

        try {
            Mail::to($profile->contact_email)->send(new PaymentReceiptMail(
                profile: $profile,
                amount: $amount,
                paymentDate: $paymentDate,
                paymentMethod: $paymentMethod,
                reference: $reference,
                receiptPdfPath: $receiptPdfPath,
            ));
        } catch (\Throwable $exception) {
            \Log::warning('Failed to send payment receipt email', [
                'profile_id' => $profile->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function storePaymentReceiptPdf(BusinessProfile $profile, BusinessPayment $payment): string
    {
        $pdf = Pdf::loadView('pdfs.payment-receipt', [
            'profile' => $profile,
            'payment' => $payment,
        ])->setPaper('a4', 'portrait');

        $relativePath = 'receipts/profile-' . $profile->id . '-payment-' . $payment->id . '.pdf';
        Storage::disk('public')->put($relativePath, $pdf->output());

        return $relativePath;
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

    private function resolveMembershipAmount(?string $membershipType, ?string $memberCategory = null): float
    {
        return (float) (\App\Models\MembershipTier::forApplication($memberCategory, $membershipType)?->annual_fee ?? 0);
    }

    // 3. Logic to Add News/Events
    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:Meeting,Workshop,Expo,News',
            'event_date' => 'nullable|date',
            'description' => 'required|string',
            'external_link' => 'nullable|url',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $data = [
            'title' => $validated['title'],
            'type' => $validated['type'],
            'event_date' => $validated['event_date'],
            'description' => $validated['description'],
            'external_link' => $validated['external_link'] ?? null,
        ];

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('events', 'public');
            $data['image_url'] = $path;
        }

        $data['event_end_date'] = $request->filled('event_end_date') ? $request->input('event_end_date') : null;

        ChamberEvent::create($data);

        return back()->with('message', 'Event posted successfully!');
    }

    // 3b. Logic to Update News/Events
    public function updateEvent(Request $request, ChamberEvent $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:Meeting,Workshop,Expo,News',
            'event_date' => 'nullable|date',
            'description' => 'required|string',
            'external_link' => 'nullable|url',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $data = [
            'title' => $validated['title'],
            'type' => $validated['type'],
            'event_date' => $validated['event_date'],
            'description' => $validated['description'],
            'external_link' => $validated['external_link'] ?? null,
        ];

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = $file->store('events', 'public');
            $data['image_url'] = $path;
        }

        $data['event_end_date'] = $request->filled('event_end_date') ? $request->input('event_end_date') : null;

        $event->update($data);

        if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['message' => 'Event updated successfully!'], 200);
        }

        return back()->with('message', 'Event updated successfully!');
    }

    // 3c. Logic to Delete News/Events
    public function deleteEvent(ChamberEvent $event)
    {
        $event->delete();
        return back()->with('message', 'Event deleted successfully!');
    }

    // 4. Display News/Events on the public page
    public function showNews()
    {
        $events = ChamberEvent::latest()->get();
        
        return Inertia::render('News', [
            'events' => $events
        ]);
    }

    // 5. Display Home page with featured content
    public function showHome()
    {
        $events = ChamberEvent::latest()->limit(2)->get();
        $approvedMembers = BusinessProfile::where('status', 'approved')->get();
        $content = $this->getPageContent('home');
        
        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'events' => $events,
            'approvedMembers' => $approvedMembers,
            'content' => $content,
            'pillars' => collect(app(ChamberContentService::class)->pillars())
                ->map(fn (array $p) => [
                    'slug' => $p['slug'],
                    'number' => $p['number'],
                    'title' => $p['title'],
                    'tagline' => $p['tagline'] ?: $p['objective'],
                    'image' => $p['heroImage'],
                    'is_cross_cutting' => (bool) $p['is_cross_cutting'],
                ])->values()->all(),
            'planPeriod' => app(ChamberContentService::class)->planPeriod(),
            'president' => collect(app(ChamberContentService::class)->board())->firstWhere('position_key', 'president')['name'] ?? null,
            'statements' => \App\Models\Statement::published()->with(['boardMember', 'business'])->get()
                ->map(fn (\App\Models\Statement $st) => $st->present())->values()->all(),
        ]);
    }

    public function showAbout(ChamberContentService $chamber)
    {
        return Inertia::render('About', [
            'content' => $chamber->page('about'),
            'pillars' => $chamber->pillars(),
            'documents' => $chamber->governanceDocuments(),
        ]);
    }

    public function showSectors(ChamberContentService $chamber)
    {
        return Inertia::render('Sectors', [
            'content' => $chamber->page('sectors'),
        ]);
    }

    public function showLeadership(ChamberContentService $chamber)
    {
        return Inertia::render('Leadership', [
            'content' => $chamber->page('leadership'),
            'boardGroups' => $chamber->boardGroups(),
            'committees' => $chamber->committees(),
        ]);
    }

    public function showMembership(ChamberContentService $chamber)
    {
        return Inertia::render('Membership', [
            'content' => $chamber->page('membership'),
            'tiers' => $chamber->tiers(),
            'registrationFee' => $chamber->registrationFee(),
            'documents' => $chamber->governanceDocuments(),
        ]);
    }

    public function showStrategicGoals(ChamberContentService $chamber)
    {
        return Inertia::render('StrategicGoals', [
            'content' => $chamber->page('strategic-goals'),
            'pillars' => $chamber->pillars(),
            'period' => $chamber->planPeriod(),
            'documents' => $chamber->governanceDocuments(),
        ]);
    }

    public function showStrategicGoalDetail(ChamberContentService $chamber, string $slug)
    {
        // Legacy 2026 goal URLs (goal-1 … goal-5) now point at the 2027–2030 plan overview.
        if (preg_match('/^goal-\d+$/', $slug)) {
            return redirect()->route('strategic-goals', status: 301);
        }

        $pillar = $chamber->pillar($slug);
        abort_if($pillar === null, 404);

        return Inertia::render('StrategicGoalDetail', [
            'goal' => $pillar,
            'seo' => \App\Support\Seo::goal($pillar),
            'allGoals' => collect($chamber->pillars())
                ->map(fn (array $p) => [
                    'slug' => $p['slug'],
                    'number' => $p['number'],
                    'title' => $p['title'],
                    'is_cross_cutting' => $p['is_cross_cutting'],
                ])
                ->all(),
        ]);
    }

    private function getPageContent(string $page): array
    {
        return app(ChamberContentService::class)->page($page);
    }

    private function getStrategicPlanProgress(): array
    {
        $defaults = [
            'goal_1' => 0,
            'goal_2' => 0,
            'goal_3' => 0,
            'goal_4' => 0,
            'goal_5' => 0,
        ];

        $stored = Setting::query()
            ->whereIn('key', [
                'strategic_plan_goal_1',
                'strategic_plan_goal_2',
                'strategic_plan_goal_3',
                'strategic_plan_goal_4',
                'strategic_plan_goal_5',
            ])
            ->pluck('value', 'key');

        foreach (array_keys($defaults) as $goalKey) {
            $storedKey = 'strategic_plan_' . $goalKey;
            if ($stored->has($storedKey)) {
                $defaults[$goalKey] = max(0, min(100, (int) $stored->get($storedKey)));
            }
        }

        return $defaults;
    }
}
