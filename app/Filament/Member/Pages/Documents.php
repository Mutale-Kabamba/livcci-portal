<?php

namespace App\Filament\Member\Pages;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\PortalDocument;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class Documents extends Page
{
    protected string $view = 'filament.member.pages.documents';

    protected static ?string $slug = 'documents';

    protected static ?string $navigationLabel = 'Documents';

    protected static ?string $title = 'Documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 4;

    public string $activeTab = 'member';

    public string $memberCategory = 'All';

    public string $chamberCategory = 'All';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function setMemberCategory(string $category): void
    {
        $this->memberCategory = $category;
    }

    public function setChamberCategory(string $category): void
    {
        $this->chamberCategory = $category;
    }

    public function getMemberDocuments(): array
    {
        $profiles = BusinessProfile::where('user_id', auth()->id())->get();
        $profileIds = $profiles->pluck('id');
        $docs = [];

        // 1. Auto & Admin Invoices
        $invoices = Invoice::with('businessProfile')
            ->whereIn('profile_id', $profileIds)
            ->latest('id')
            ->get();

        foreach ($invoices as $invoice) {
            $docs[] = [
                'title' => 'Invoice ' . ($invoice->invoice_number ?: '#' . $invoice->id),
                'category' => 'Invoice',
                'business' => $invoice->businessProfile?->company_name ?? 'Business',
                'meta' => 'ZMW ' . number_format((float) $invoice->amount, 2) . ' · ' . ucfirst((string) $invoice->status),
                'date' => $invoice->created_at?->format('d M Y'),
                'url' => route('profile.business.invoice.download', $invoice->profile_id),
                'badge_color' => 'info',
            ];
        }

        // 2. Payment Receipts
        $payments = BusinessPayment::with('profile')
            ->whereIn('profile_id', $profileIds)
            ->latest('payment_date')
            ->get();

        foreach ($payments as $payment) {
            if (blank($payment->receipt_pdf_path)) {
                continue;
            }
            $docs[] = [
                'title' => 'Receipt ' . ($payment->reference ?: '#' . $payment->id),
                'category' => 'Receipt',
                'business' => $payment->profile?->company_name ?? 'Business',
                'meta' => 'ZMW ' . number_format((float) $payment->amount, 2) . ' · ' . ($payment->payment_method ?: 'Payment'),
                'date' => $payment->payment_date?->format('d M Y'),
                'url' => route('profile.business.receipt.download', $payment),
                'badge_color' => 'success',
            ];
        }

        // 3. Uploaded Company Documents from BusinessProfile.document_paths
        $labelMap = [
            'certificate_of_incorporation' => 'Certificate of Incorporation',
            'tpin_certificate' => 'TPIN Certificate',
            'zra_tax_clearance' => 'ZRA Tax Clearance',
            'napsa_certificate' => 'NAPSA Certificate',
            'wcfcb_certificate' => 'WCFCB Certificate',
            'company_profile' => 'Company Profile',
            'proof_of_payment' => 'Proof of Payment',
        ];

        foreach ($profiles as $profile) {
            $rawPaths = $profile->document_paths;
            $paths = is_array($rawPaths)
                ? $rawPaths
                : (is_string($rawPaths) ? (json_decode($rawPaths, true) ?: []) : []);

            foreach ($paths as $key => $path) {
                if (! is_string($path) || trim($path) === '') {
                    continue;
                }
                $docs[] = [
                    'title' => $labelMap[$key] ?? ucwords(str_replace('_', ' ', (string) $key)),
                    'category' => 'Company Document',
                    'business' => $profile->company_name,
                    'meta' => 'Submitted registration document',
                    'date' => $profile->created_at?->format('d M Y'),
                    'url' => str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : Storage::disk('public')->url($path),
                    'badge_color' => 'gray',
                ];
            }
        }

        // 4. PortalDocument records scoped to this member (Quotations, extra Invoices/Receipts/Company Docs)
        $portalDocs = PortalDocument::with('businessProfile')
            ->where('scope', 'member')
            ->where('is_public', true)
            ->whereIn('business_profile_id', $profileIds)
            ->latest('document_date')
            ->get();

        foreach ($portalDocs as $doc) {
            $docs[] = [
                'title' => $doc->title,
                'category' => $doc->category,
                'business' => $doc->businessProfile?->company_name ?? 'Business',
                'meta' => $doc->description ?: $doc->category,
                'date' => ($doc->document_date ?? $doc->created_at)?->format('d M Y'),
                'url' => Storage::disk('public')->url($doc->file_path),
                'badge_color' => match ($doc->category) {
                    'Invoice' => 'info',
                    'Receipt' => 'success',
                    'Quotation' => 'warning',
                    default => 'gray',
                },
            ];
        }

        if ($this->memberCategory !== 'All') {
            $docs = array_values(array_filter($docs, fn ($d) => $d['category'] === $this->memberCategory));
        }

        return $docs;
    }

    public function getChamberDocuments()
    {
        $query = PortalDocument::query()
            ->where('scope', 'chamber')
            ->where('is_public', true)
            ->latest('document_date')
            ->latest('id');

        if ($this->chamberCategory !== 'All') {
            $query->where('category', $this->chamberCategory);
        }

        return $query->get();
    }
}
