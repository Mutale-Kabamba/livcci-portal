<?php

namespace App\Filament\Member\Actions;

use App\Support\BusinessActivities;
use App\Mail\InvoiceIssuedMail;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use App\Models\MembershipTier;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Support\Collection;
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
            ->modalHeading('Register a business')
            ->modalDescription('Three short steps. Fields marked * are required.')
            ->modalIcon(Heroicon::OutlinedBuildingOffice2)
            ->modalWidth('4xl')
            ->modalSubmitActionLabel('Submit Business Profile')
            ->visible(fn (): bool => BusinessProfile::where('user_id', auth()->id())->count() < 4)
            ->steps([
                Step::make('Business')
                    ->description('Company & membership')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->schema([
                        Section::make('Company details')
                            ->description('How your business will appear in the Chamber directory.')
                            ->icon(Heroicon::OutlinedBuildingOffice2)
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextInput::make('company_name')
                                    ->label('Business name')
                                    ->placeholder('e.g. Zambezi Trading Ltd')
                                    ->required()
                                    ->maxLength(255),

                                BusinessActivities::sectorSelect(),

                                Textarea::make('short_description')
                                    ->label('Nature of business')
                                    ->placeholder('Briefly describe what your business does, its products or services.')
                                    ->helperText('Up to 500 characters.')
                                    ->required()
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->columnSpanFull(),

                                BusinessActivities::activitiesField(),

                                FileUpload::make('logo')
                                    ->label('Company logo')
                                    ->helperText('Optional. PNG or JPG, up to 2 MB.')
                                    ->disk('public')
                                    ->directory('logos')
                                    ->image()
                                    ->imagePreviewHeight('96')
                                    ->maxSize(2048)
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Membership')
                            ->description('Your category is based on the number of employees (LivCCI Constitution).')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->compact()
                            ->columns(2)
                            ->schema([
                                Select::make('member_type')
                                    ->label('Membership type')
                                    ->placeholder('Choose a type')
                                    ->native(false)
                                    ->options([
                                        'Corporate' => 'Corporate',
                                        'Ordinary' => 'Ordinary',
                                        'Associate' => 'Associate',
                                        'Cooperative' => 'Cooperative',
                                    ])
                                    ->required(),

                                TextInput::make('number_of_employees')
                                    ->label('Number of employees')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->suffix('staff')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        $tier = MembershipTier::forEmployeeCount(is_numeric($state) ? (int) $state : null);
                                        if ($tier) {
                                            $set('member_category', $tier->option_label);
                                        }
                                    }),

                                Radio::make('member_category')
                                    ->label('Membership category')
                                    ->helperText('Suggested from your employee count. You can change it.')
                                    ->options(fn (): array => self::tiers()->mapWithKeys(fn (MembershipTier $tier) => [
                                        $tier->option_label => $tier->name,
                                    ])->all())
                                    ->descriptions(fn (): array => self::tiers()->mapWithKeys(fn (MembershipTier $tier) => [
                                        $tier->option_label => trim(($tier->employee_band ? $tier->employee_band . ' · ' : '') . 'ZMW ' . number_format((float) $tier->annual_fee) . ' per year'),
                                    ])->all())
                                    ->columns(2)
                                    ->gridDirection('row')
                                    ->live()
                                    ->required()
                                    ->columnSpanFull(),

                                Callout::make(fn (Get $get): string => self::feeHeading($get('member_category')))
                                    ->description(fn (): string => now()->month >= 7
                                        ? 'You are joining in the second half of the year, so your first invoice is 50% of the annual fee. Renewals fall due every 1 January.'
                                        : 'Your first invoice covers the full year. Renewals fall due every 1 January.')
                                    ->icon(Heroicon::OutlinedBanknotes)
                                    ->info()
                                    ->visible(fn (Get $get): bool => filled($get('member_category')))
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Step::make('Contacts')
                    ->description('People & how to reach you')
                    ->icon(Heroicon::OutlinedPhone)
                    ->schema([
                        Section::make('Business contact')
                            ->description('Used for invoices, receipts and Chamber communication.')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_email')
                                    ->label('Email address')
                                    ->email()
                                    ->prefixIcon(Heroicon::OutlinedEnvelope)
                                    ->placeholder('info@yourbusiness.com')
                                    ->default(fn (): ?string => auth()->user()?->email)
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('phone')
                                    ->label('Telephone')
                                    ->tel()
                                    ->prefixIcon(Heroicon::OutlinedPhone)
                                    ->placeholder('+260 97X XXX XXX')
                                    ->required()
                                    ->maxLength(50),

                                TextInput::make('address')
                                    ->label('Physical address')
                                    ->prefixIcon(Heroicon::OutlinedMapPin)
                                    ->placeholder('Plot / street, area, Livingstone')
                                    ->required()
                                    ->maxLength(500),

                                TextInput::make('website_url')
                                    ->label('Website')
                                    ->url()
                                    ->prefixIcon(Heroicon::OutlinedGlobeAlt)
                                    ->placeholder('https://example.com')
                                    ->helperText('Optional.')
                                    ->maxLength(255),
                            ]),

                        Section::make('Owner / Director')
                            ->icon(Heroicon::OutlinedUser)
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextInput::make('owner_director_name')
                                    ->label('Full name')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('owner_director_phone')
                                    ->label('Phone')
                                    ->tel()
                                    ->prefixIcon(Heroicon::OutlinedPhone)
                                    ->required()
                                    ->maxLength(50),
                            ]),

                        Section::make('Alternative contact person')
                            ->description('Optional. Someone we can reach if the owner is unavailable.')
                            ->icon(Heroicon::OutlinedUsers)
                            ->compact()
                            ->collapsible()
                            ->collapsed()
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_person_name')
                                    ->label('Full name')
                                    ->maxLength(255),

                                TextInput::make('contact_person_phone')
                                    ->label('Phone')
                                    ->tel()
                                    ->prefixIcon(Heroicon::OutlinedPhone)
                                    ->maxLength(50),
                            ]),
                    ]),

                Step::make('Registration')
                    ->description('Statutory numbers & documents')
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->schema([
                        Section::make('Statutory registration')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextInput::make('tpin')
                                    ->label('TPIN')
                                    ->placeholder('10 digits')
                                    ->helperText('Your ZRA Taxpayer Identification Number.')
                                    ->required()
                                    ->regex('/^\d{10}$/')
                                    ->validationMessages(['regex' => 'The TPIN must be exactly 10 digits.'])
                                    ->unique('business_profiles', 'tpin')
                                    ->maxLength(10),

                                TextInput::make('pacra_reg_no')
                                    ->label('PACRA registration no.')
                                    ->helperText('Optional.')
                                    ->unique('business_profiles', 'pacra_reg_no')
                                    ->maxLength(50),

                                TextInput::make('napsa_reg_number')
                                    ->label('NAPSA registration no.')
                                    ->helperText('Optional.')
                                    ->maxLength(50),

                                TextInput::make('wcfcb_number')
                                    ->label('WCFCB number')
                                    ->helperText('Optional.')
                                    ->maxLength(50),

                                TextInput::make('annual_turnover')
                                    ->label('Annual turnover')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('ZMW')
                                    ->helperText('Optional. Kept confidential.'),
                            ]),

                        Section::make('Supporting documents')
                            ->description('PDF, JPG or PNG, up to 5 MB each. You can also upload these later.')
                            ->icon(Heroicon::OutlinedPaperClip)
                            ->compact()
                            ->columns(2)
                            ->schema([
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
                                    ->label('Company Profile')
                                    ->helperText('PDF or Word document.')
                                    ->disk('public')
                                    ->directory('documents')
                                    ->acceptedFileTypes([
                                        'application/pdf',
                                        'application/msword',
                                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    ])
                                    ->maxSize(5120),
                            ]),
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

                    $tier = \App\Models\MembershipTier::forApplication(
                        $data['member_category'] ?? null,
                        $data['member_type'] ?? null,
                        isset($data['number_of_employees']) ? (int) $data['number_of_employees'] : null,
                    );
                    $annualFee = $tier?->firstYearFee() ?? 0.0;
                    $registrationFee = app(\App\Services\ChamberContentService::class)->registrationFee();

                    $profile = BusinessProfile::create([
                        'user_id' => $userId,
                        'company_name' => $data['company_name'],
                        'industry_sector' => $data['industry_sector'],
                        'member_type' => $data['member_type'],
                        'member_category' => $data['member_category'],
                        'business_activities' => $data['business_activities'] ?? [],
                        'short_description' => $data['short_description'],
                        'logo_url' => ! empty($data['logo']) ? \App\Support\PublicFile::url($data['logo']) : null,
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
                        'registration_fee' => $registrationFee,
                        'membership_tier_id' => $tier?->id,
                        'membership_class' => $tier?->class ?? \App\Models\MembershipTier::CLASS_CHAMBER,
                        'standing' => BusinessProfile::STANDING_PENDING,
                        'total_paid' => 0,
                        'is_active' => false,
                        'status' => 'pending',
                    ]);

                    $invoiceNumber = self::generateInvoiceNumber();
                    $invoice = Invoice::create([
                        'profile_id' => $profile->id,
                        'amount' => $annualFee + $registrationFee,
                        'status' => 'Unpaid',
                        'invoice_number' => $invoiceNumber,
                        'due_date' => now()->addDays(30)->toDateString(),
                    ]);

                    \App\Models\MembershipSubscription::openFor($profile, (int) now()->year, $invoice, $annualFee);

                    $pdf = Pdf::loadView('pdfs.premium-invoice', [
                        'profile' => $profile->fresh(),
                        'invoiceNumber' => $invoiceNumber,
                        'invoiceDate' => now(),
                        'annualFee' => $annualFee,
                        'registrationFee' => $registrationFee,
                        'minimumToActivate' => $registrationFee + $annualFee * 0.5,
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

    /** Chamber and associate tiers members can apply for (honorary is conferred, not applied for). */
    private static function tiers(): Collection
    {
        return once(fn () => MembershipTier::active()
            ->where('class', '!=', MembershipTier::CLASS_HONORARY)
            ->get());
    }

    private static function feeHeading(?string $category): string
    {
        $tier = MembershipTier::resolve($category);
        if (! $tier) {
            return 'Choose a category to see your fee';
        }

        $registrationFee = app(\App\Services\ChamberContentService::class)->registrationFee();
        $heading = 'First invoice: ZMW ' . number_format($tier->firstYearFee() + $registrationFee, 2)
            . ' (' . $tier->name . ', ZMW ' . number_format((float) $tier->annual_fee) . ' per year';

        return $heading . ($registrationFee > 0 ? ', plus ZMW ' . number_format($registrationFee) . ' one-time registration fee)' : ')');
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
