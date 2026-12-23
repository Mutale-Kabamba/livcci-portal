<?php

namespace App\Filament\Member\Resources;

use App\Filament\Member\Resources\MyBusinessResource\Pages\EditMyBusiness;
use App\Filament\Member\Resources\MyBusinessResource\Pages\ListMyBusinesses;
use App\Filament\Member\Resources\MyBusinessResource\Pages\ViewMyBusiness;
use App\Filament\Support\RegistrationFields;
use App\Models\BusinessProfile;
use App\Support\BusinessActivities;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MyBusinessResource extends Resource
{
    protected static ?string $model = BusinessProfile::class;

    protected static ?string $slug = 'my-businesses';

    protected static ?string $navigationLabel = 'My Businesses';

    protected static ?string $modelLabel = 'Business Profile';

    protected static ?string $pluralModelLabel = 'My Businesses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Callout::make('Changes requested by the Secretariat')
                ->description(fn (?BusinessProfile $record): string => trim(
                    collect($record?->verification_issues ?? [])->map(fn ($k) => '• ' . (BusinessProfile::VERIFICATION_ISSUES[$k] ?? $k))->implode("\n")
                    . "\n\n" . ($record?->verification_feedback ?? '')
                ))
                ->warning()
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->visible(fn (?BusinessProfile $record): bool => $record?->verification_status === BusinessProfile::VERIFICATION_CHANGES)
                ->columnSpanFull(),

            Group::make()->columnSpan(['lg' => 2])->schema([
            Section::make('Company')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->columns(2)
                ->schema([
                    TextInput::make('company_name')->label('Business name')->required()->maxLength(255),
                    BusinessActivities::sectorSelect('Sector'),
                    Textarea::make('short_description')->label('Nature of business')->required()->rows(3)->maxLength(500)->columnSpanFull(),
                    BusinessActivities::activitiesField(),
                ]),

            Section::make('Contacts')
                ->icon(Heroicon::OutlinedPhone)
                ->columns(2)
                ->schema([
                    TextInput::make('contact_email')->label('Email')->email()->prefixIcon(Heroicon::OutlinedEnvelope)->required(),
                    TextInput::make('phone')->label('Telephone')->tel()->prefixIcon(Heroicon::OutlinedPhone)->required(),
                    TextInput::make('website_url')->label('Website')->url()->prefixIcon(Heroicon::OutlinedGlobeAlt)->maxLength(255),
                    Textarea::make('address')->label('Physical address')->rows(2)->maxLength(500),
                    TextInput::make('owner_director_name')->label('Primary contact')->maxLength(255),
                    TextInput::make('contact_role')->label('Role / title')->maxLength(100),
                    TextInput::make('owner_director_phone')->label('Primary contact phone')->tel()->maxLength(50),
                    TextInput::make('contact_person_name')->label('Alternative contact')->maxLength(255),
                    TextInput::make('contact_person_phone')->label('Alternative contact phone')->tel()->maxLength(50),
                ]),

            Section::make('Registration category')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->columns(2)
                ->schema(RegistrationFields::category(requireCategory: false)),

            Section::make('Tax compliance')
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->columns(2)
                ->schema([
                    TextInput::make('tpin')->label('TPIN')->required()
                        ->regex('/^\d{10}$/')->validationMessages(['regex' => 'The TPIN must be exactly 10 digits.'])
                        ->unique('business_profiles', 'tpin', ignoreRecord: true),
                    TextInput::make('napsa_reg_number')->label('NAPSA registration no.')->maxLength(50),
                    TextInput::make('wcfcb_number')->label('WCFCB number')->maxLength(50),
                ]),

            ]),

            Group::make()->columnSpan(['lg' => 1])->schema([
            Section::make('Supporting documents')
                ->description('Remove a file and upload a new one to replace it. PDF, JPG or PNG, up to ' . (\App\Support\ApplicationRequirements::MAX_FILE_KB / 1024) . ' MB each.')
                ->icon(Heroicon::OutlinedPaperClip)
                ->schema(RegistrationFields::documents(enforce: false)),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Approval progress')
                ->description('Your business appears in the member directory once both steps are approved.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columnSpanFull()
                ->schema([
                    View::make('filament.shared.approval-steps')->viewData(['audience' => 'member']),
                ]),

            Group::make()
                ->columnSpan(['lg' => 2])
                ->schema([
                    Section::make()
                        ->schema([
                            Flex::make([
                                ImageEntry::make('logo_url')
                                    ->hiddenLabel()
                                    ->circular()
                                    ->imageSize(64)
                                    ->grow(false)
                                    ->defaultImageUrl(fn (BusinessProfile $record): string => \App\Support\Initials::avatar($record->company_name)),
                                Group::make([
                                    TextEntry::make('company_name')->hiddenLabel()->size('lg')->weight('bold'),
                                    TextEntry::make('industry_sector')->hiddenLabel()->color('gray')->icon(Heroicon::OutlinedBriefcase),
                                ]),
                            ])->verticallyAlignCenter(),
                            TextEntry::make('short_description')->label('Nature of business')->placeholder('—'),
                            TextEntry::make('business_activities')->label('Activities')->badge()->color('info')
                                ->visible(fn (BusinessProfile $record): bool => filled($record->business_activities)),
                        ]),

                    Section::make('Documents')
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->description('Upload missing documents or replace existing ones directly here (PDF, JPG, or PNG, max 10 MB).')
                        ->schema([
                            View::make('filament.shared.document-list'),
                        ]),

                    Section::make('Contacts')
                        ->icon(Heroicon::OutlinedPhone)
                        ->columns(2)
                        ->schema([
                            TextEntry::make('contact_email')->label('Email')->icon(Heroicon::OutlinedEnvelope)->copyable(),
                            TextEntry::make('phone')->label('Telephone')->icon(Heroicon::OutlinedPhone),
                            TextEntry::make('website_url')->label('Website')->url(fn ($state) => $state, true)->placeholder('—'),
                            TextEntry::make('address')->label('Address')->placeholder('—'),
                            TextEntry::make('owner_director_name')->label('Primary contact')
                                ->helperText(fn (BusinessProfile $record): ?string => collect([$record->contact_role, $record->owner_director_phone])->filter()->implode(' · ') ?: null)->placeholder('—'),
                            TextEntry::make('contact_person_name')->label('Alternative contact')
                                ->helperText(fn (BusinessProfile $record): ?string => $record->contact_person_phone)->placeholder('—'),
                        ]),

                    Section::make('Registration')
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->columns(4)
                        ->schema([
                            TextEntry::make('registration_category_label')->label('Category')->placeholder('Not set')->columnSpan(2),
                            TextEntry::make('is_tourism')->label('Tourism')->formatStateUsing(fn ($state): string => $state ? 'Yes (ZTA licence)' : 'No'),
                            TextEntry::make('turnover_bracket')->label('Turnover')->formatStateUsing(fn (?string $state): string => \App\Support\ApplicationRequirements::TURNOVER_BRACKETS[$state] ?? '—')->placeholder('—'),
                            TextEntry::make('tpin')->label('TPIN')->copyable(),
                            TextEntry::make('pacra_reg_no')->label('PACRA')->placeholder('—'),
                            TextEntry::make('business_reg_number')->label('Reg. no.')->placeholder('—')
                                ->visible(fn (BusinessProfile $record): bool => filled($record->business_reg_number)),
                            TextEntry::make('napsa_reg_number')->label('NAPSA')->placeholder('—'),
                            TextEntry::make('wcfcb_number')->label('WCFCB')->placeholder('—'),
                        ]),
                ]),

            Group::make()
                ->columnSpan(['lg' => 1])
                ->schema([
                    Section::make('Fees & dates')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->schema([
                            View::make('filament.shared.fee-summary'),
                        ]),

                    Section::make('Membership')
                        ->icon(Heroicon::OutlinedIdentification)
                        ->schema([
                            TextEntry::make('membershipTier.name')->label('Category')->inlineLabel()
                                ->placeholder(fn (BusinessProfile $record) => $record->member_category ?: '—'),
                            TextEntry::make('annual_fee')->label('Annual fee')->money('ZMW')->inlineLabel(),
                            TextEntry::make('membership_id')->label('Member no.')->inlineLabel()->placeholder('Assigned when listed'),
                            TextEntry::make('standing')->label('Standing')->inlineLabel()->badge()
                                ->formatStateUsing(fn (?string $state): string => BusinessProfile::STANDINGS[$state] ?? ucfirst((string) $state))
                                ->color(fn (?string $state): string => match ($state) {
                                    BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY => 'success',
                                    BusinessProfile::STANDING_SUSPENDED, BusinessProfile::STANDING_TERMINATED => 'danger',
                                    default => 'warning',
                                }),
                            TextEntry::make('created_at')->label('Registered')->inlineLabel()->date('j M Y'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 2,
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriptions', 'membershipTier'])->withExists(['payments as has_pending_payment' => fn ($q) => $q->where('status', 'pending_verification')]))
            ->columns([
                Stack::make([
                    Split::make([
                        ImageColumn::make('logo_url')
                            ->circular()
                            ->imageSize(44)
                            ->grow(false)
                            ->defaultImageUrl(fn (BusinessProfile $record): string => \App\Support\Initials::avatar($record->company_name)),
                        Stack::make([
                            TextColumn::make('company_name')
                                ->label('Business')
                                ->searchable()
                                ->sortable()
                                ->weight('bold')
                                ->size('md'),
                            TextColumn::make('industry_sector')
                                ->color('gray')
                                ->size('xs')
                                ->description(fn (BusinessProfile $record): ?string => $record->membershipTier?->name)
                                ->searchable(),
                        ])->space(1),
                        TextColumn::make('listed')
                            ->badge()
                            ->grow(false)
                            ->getStateUsing(fn (BusinessProfile $record): string => $record->isListed() ? 'Listed' : 'Not listed')
                            ->icon(fn (string $state): Heroicon => $state === 'Listed' ? Heroicon::CheckBadge : Heroicon::OutlinedClock)
                            ->color(fn (string $state): string => $state === 'Listed' ? 'success' : 'gray'),
                    ])->from('sm'),
                    Split::make([
                        TextColumn::make('verification_status')
                            ->badge()
                            ->grow(false)
                            ->formatStateUsing(fn (?string $state): string => 'Details · ' . (BusinessProfile::VERIFICATIONS[$state] ?? 'Under review'))
                            ->color(fn (?string $state): string => match ($state) {
                                BusinessProfile::VERIFICATION_APPROVED => 'success',
                                BusinessProfile::VERIFICATION_CHANGES => 'danger',
                                BusinessProfile::VERIFICATION_RESUBMITTED => 'info',
                                default => 'warning',
                            }),
                        TextColumn::make('payment_state')
                            ->badge()
                            ->getStateUsing(fn (BusinessProfile $record): string => $record->paymentApprovalState())
                            ->formatStateUsing(fn (string $state): string => 'Payment · ' . (BusinessProfile::PAYMENT_STATES[$state] ?? $state))
                            ->color(fn (string $state): string => match ($state) {
                                BusinessProfile::PAYMENT_PAID => 'success',
                                BusinessProfile::PAYMENT_PARTIAL => 'info',
                                BusinessProfile::PAYMENT_AWAITING => 'warning',
                                default => 'danger',
                            }),
                    ]),
                    ViewColumn::make('money')->view('filament.member.cards.business-money'),
                ])->space(3),
            ])
            ->recordActions([
                \App\Filament\Member\Resources\MyBusinessResource\Pages\ResubmitAction::make(),
                ViewAction::make(),
                EditAction::make()
                    ->label(fn (BusinessProfile $record): string => $record->verification_status === BusinessProfile::VERIFICATION_CHANGES ? 'Make changes' : 'Edit')
                    ->color(fn (BusinessProfile $record): string => $record->verification_status === BusinessProfile::VERIFICATION_CHANGES ? 'warning' : 'gray'),
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->url(fn (BusinessProfile $record): string => route('profile.business.invoice.download', $record))
                    ->openUrlInNewTab(),
                Action::make('certificate')
                    ->label('Certificate')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('success')
                    ->visible(fn (BusinessProfile $record): bool => $record->isListed())
                    ->url(fn (BusinessProfile $record): string => route('profile.business.certificate.download', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyBusinesses::route('/'),
            'view' => ViewMyBusiness::route('/{record}'),
            'edit' => EditMyBusiness::route('/{record}/edit'),
        ];
    }
}
