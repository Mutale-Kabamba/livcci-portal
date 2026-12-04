<?php

namespace App\Filament\Member\Actions;

use App\Mail\InvoiceIssuedMail;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AddBusinessAction
{
    public static function make(string $name = 'addBusiness', ?string $label = null): Action
    {
        return Action::make($name)
            ->label($label ?? function (): string {
                $count = BusinessProfile::where('user_id', auth()->id())->count();

                return "Add Business ({$count}/4)";
            })
            ->icon(Heroicon::OutlinedPlus)
            ->color('gray')
            ->modalHeading('Add Business Profile')
            ->modalDescription('Register your business with the Livingstone Chamber of Commerce and Industry.')
            ->modalWidth('4xl')
            ->modalSubmitActionLabel('Submit Business Profile')
            ->visible(fn (): bool => BusinessProfile::where('user_id', auth()->id())->count() < 4)
            ->steps([
                Step::make('Business Info')
                    ->description('Core company & membership details')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('company_name')
                            ->label('Business Name')
                            ->required()
                            ->maxLength(255),

                        Select::make('industry_sector')
                            ->label('Business Sector')
                            ->options([
                                'Tourism & Hospitality' => 'Tourism & Hospitality',
                                'Trade & Commerce' => 'Trade & Commerce',
                                'Financial Services' => 'Financial Services',
                                'Construction & Engineering' => 'Construction & Engineering',
                                'Agriculture & Manufacturing' => 'Agriculture & Manufacturing',
                                'Cooperatives & Social Enterprise' => 'Cooperatives & Social Enterprise',
                                'IT & Creative Media' => 'IT & Creative Media',
                            ])
                            ->required(),

                        Select::make('member_type')
                            ->label('Membership Type')
                            ->options([
                                'Corporate' => 'Corporate',
                                'Ordinary' => 'Ordinary',
                                'Associate' => 'Associate',
                                'Cooperative' => 'Cooperative',
                            ])
                            ->required(),

                        Select::make('member_category')
                            ->label('Membership Category')
                            ->options([
                                'Category A: Up to 10 employees' => 'Category A: Up to 10 employees (ZMW 1,800/yr)',
                                'Category B: 11–50 employees' => 'Category B: 11–50 employees (ZMW 3,000/yr)',
                                'Category C: 51–100 employees' => 'Category C: 51–100 employees (ZMW 3,600/yr)',
                                'Category D: 100+ employees' => 'Category D: 100+ employees (ZMW 6,000/yr)',
                            ])
                            ->required(),

                        TagsInput::make('business_activities')
                            ->label('Business Activities')
                            ->placeholder('Type an activity and press Enter')
                            ->columnSpanFull(),

                        Textarea::make('short_description')
                            ->label('Nature of Business')
                            ->placeholder('Describe what your business does')
                            ->required()
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),

                        FileUpload::make('logo')
                            ->label('Company Logo (Optional)')
                            ->disk('public')
                            ->directory('logos')
                            ->image()
                            ->maxSize(2048)
                            ->columnSpanFull(),
                    ]),

                Step::make('Contact & Leadership')
                    ->description('Business contacts & key persons')
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')
                            ->label('Contact Email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Telephone Number')
                            ->tel()
                            ->placeholder('+260 97X XXX XXX')
                            ->required()
                            ->maxLength(50),

                        TextInput::make('website_url')
                            ->label('Website URL')
                            ->url()
                            ->placeholder('https://example.com')
                            ->maxLength(255),

                        TextInput::make('address')
                            ->label('Street Address')
                            ->required()
                            ->maxLength(500),

                        TextInput::make('owner_director_name')
                            ->label('Owner / Director Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('owner_director_phone')
                            ->label('Owner / Director Phone')
                            ->tel()
                            ->required()
                            ->maxLength(50),

                        TextInput::make('contact_person_name')
                            ->label('Contact Person Name (Optional)')
                            ->maxLength(255),

                        TextInput::make('contact_person_phone')
                            ->label('Contact Person Phone (Optional)')
                            ->tel()
                            ->maxLength(50),
                    ]),

                Step::make('Registration & Docs')
                    ->description('Statutory numbers & supporting files')
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->columns(2)
                    ->schema([
                        TextInput::make('tpin')
                            ->label('TPIN (10 digits)')
                            ->required()
                            ->regex('/^\d{10}$/')
                            ->unique('business_profiles', 'tpin')
                            ->maxLength(10),

                        TextInput::make('pacra_reg_no')
                            ->label('PACRA Registration No.')
                            ->unique('business_profiles', 'pacra_reg_no')
                            ->maxLength(50),

                        TextInput::make('napsa_reg_number')
                            ->label('NAPSA Registration No. (Optional)')
                            ->maxLength(50),

                        TextInput::make('wcfcb_number')
                            ->label('WCFCB Number (Optional)')
                            ->maxLength(50),

                        TextInput::make('number_of_employees')
                            ->label('Number of Employees')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required(),

                        TextInput::make('annual_turnover')
                            ->label('Annual Turnover (ZMW, Optional)')
                            ->numeric()
                            ->minValue(0),

                        FileUpload::make('certificate_of_incorporation')
                            ->label('Certificate of Incorporation')
                            ->disk('public')
                            ->directory('documents')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(5120),

                        FileUpload::make('tpin_certificate')
                            ->label('TPIN Certificate')
                            ->disk('public')
                            ->directory('documents')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(5120),

                        FileUpload::make('zra_tax_clearance')
                            ->label('ZRA Tax Clearance')
                            ->disk('public')
                            ->directory('documents')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(5120),

                        FileUpload::make('company_profile')
                            ->label('Company Profile (PDF/DOC)')
                            ->disk('public')
                            ->directory('documents')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->maxSize(5120),
                    ]),
            ])
            ->action(function (array $data): void {
                $userId = auth()->id();

                if (BusinessProfile::where('user_id', $userId)->count() >= 4) {
                    Notification::make()
                        ->title('Maximum of 4 business profiles reached.')
                        ->danger()
                        ->send();

                    return;
                }

                $profile = DB::transaction(function () use ($data, $userId): BusinessProfile {
                    $documentPaths = [];
                    foreach (['certificate_of_incorporation', 'tpin_certificate', 'zra_tax_clearance', 'company_profile'] as $docKey) {
                        if (! empty($data[$docKey])) {
                            $documentPaths[$docKey] = $data[$docKey];
                        }
                    }

                    $annualFee = self::resolveAnnualFee($data['member_category'] ?? null, $data['member_type'] ?? null);

                    $profile = BusinessProfile::create([
                        'user_id' => $userId,
                        'company_name' => $data['company_name'],
                        'industry_sector' => $data['industry_sector'],
                        'member_type' => $data['member_type'],
                        'member_category' => $data['member_category'],
                        'business_activities' => $data['business_activities'] ?? [],
                        'short_description' => $data['short_description'],
                        'logo_url' => ! empty($data['logo']) ? Storage::disk('public')->url($data['logo']) : null,
                        'contact_email' => $data['contact_email'],
                        'phone' => $data['phone'],
                        'website_url' => $data['website_url'] ?? null,
                        'address' => $data['address'],
                        'owner_director_name' => $data['owner_director_name'],
                        'owner_director_phone' => $data['owner_director_phone'],
                        'contact_person_name' => $data['contact_person_name'] ?? null,
                        'contact_person_phone' => $data['contact_person_phone'] ?? null,
                        'tpin' => $data['tpin'],
                        'pacra_reg_no' => $data['pacra_reg_no'] ?? null,
                        'napsa_reg_number' => $data['napsa_reg_number'] ?? null,
                        'wcfcb_number' => $data['wcfcb_number'] ?? null,
                        'number_of_employees' => (int) ($data['number_of_employees'] ?? 1),
                        'annual_turnover' => $data['annual_turnover'] ?? null,
                        'document_paths' => ! empty($documentPaths) ? json_encode($documentPaths) : null,
                        'annual_fee' => $annualFee,
                        'total_paid' => 0,
                        'is_active' => false,
                        'status' => 'pending',
                    ]);

                    $invoiceNumber = self::generateInvoiceNumber();
                    $invoice = Invoice::create([
                        'profile_id' => $profile->id,
                        'amount' => $annualFee,
                        'status' => 'Unpaid',
                        'invoice_number' => $invoiceNumber,
                        'due_date' => now()->addDays(30)->toDateString(),
                    ]);

                    $pdf = Pdf::loadView('pdfs.premium-invoice', [
                        'profile' => $profile->fresh(),
                        'invoiceNumber' => $invoiceNumber,
                        'invoiceDate' => now(),
                        'annualFee' => $annualFee,
                        'minimumToActivate' => $annualFee * 0.5,
                    ])->setPaper('a4', 'portrait');

                    $invoicePath = 'invoices/profile-' . $profile->id . '-' . now()->format('YmdHis') . '.pdf';
                    Storage::disk('public')->put($invoicePath, $pdf->output());
                    $profile->update(['invoice_pdf_path' => $invoicePath]);

                    if (! blank($profile->contact_email)) {
                        try {
                            Mail::to($profile->contact_email)->send(new InvoiceIssuedMail($profile->fresh(), $invoice));
                        } catch (\Throwable $e) {
                            Log::warning('Failed to send initial invoice email', [
                                'profile_id' => $profile->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }

                    return $profile;
                });

                Notification::make()
                    ->title("{$profile->company_name} registered!")
                    ->body('Your initial membership invoice has been generated and is ready to pay.')
                    ->success()
                    ->send();
            });
    }

    private static function resolveAnnualFee(?string $memberCategory, ?string $memberType): float
    {
        $category = strtolower((string) $memberCategory);
        if (str_contains($category, 'category a')) return 1800;
        if (str_contains($category, 'category b')) return 3000;
        if (str_contains($category, 'category c')) return 3600;
        if (str_contains($category, 'category d')) return 6000;

        if ($memberType === 'Corporate') return 3000;

        return 1800;
    }

    private static function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'INV-' . $year . '-';
        $nextSequence = 1;

        $last = Invoice::query()
            ->where('invoice_number', 'like', $prefix . '%')
            ->latest('id')
            ->value('invoice_number');

        if ($last && preg_match('/^INV-' . $year . '-(\d{3})$/', $last, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (Invoice::where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
