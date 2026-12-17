<?php

namespace App\Filament\Resources\BusinessProfiles\Schemas;

use App\Filament\Support\RegistrationFields;
use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Support\BusinessActivities;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BusinessProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Company')
                            ->icon(Heroicon::OutlinedBuildingOffice2)
                            ->columns(2)
                            ->schema([
                                TextInput::make('company_name')
                                    ->label('Business name')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                BusinessActivities::sectorSelect('Sector'),
                                TextInput::make('number_of_employees')
                                    ->label('Employees')
                                    ->numeric()
                                    ->minValue(0),
                                Textarea::make('short_description')
                                    ->label('Nature of business')
                                    ->required()
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                                Textarea::make('description')
                                    ->label('Full description')
                                    ->rows(4)
                                    ->helperText('Optional longer profile shown in the directory.')
                                    ->columnSpanFull(),
                                BusinessActivities::activitiesField(required: false),
                            ]),

                        Section::make('Contacts')
                            ->icon(Heroicon::OutlinedPhone)
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_email')
                                    ->label('Email')
                                    ->email()
                                    ->prefixIcon(Heroicon::OutlinedEnvelope)
                                    ->required(),
                                TextInput::make('phone')
                                    ->label('Telephone')
                                    ->tel()
                                    ->prefixIcon(Heroicon::OutlinedPhone)
                                    ->required(),
                                TextInput::make('website_url')
                                    ->label('Website')
                                    ->url()
                                    ->prefixIcon(Heroicon::OutlinedGlobeAlt),
                                Textarea::make('address')
                                    ->label('Physical address')
                                    ->rows(2),
                                TextInput::make('owner_director_name')
                                    ->label('Primary contact'),
                                TextInput::make('contact_role')
                                    ->label('Role / title'),
                                TextInput::make('owner_director_phone')
                                    ->label('Primary contact phone')
                                    ->tel(),
                                TextInput::make('contact_person_name')
                                    ->label('Alternative contact'),
                                TextInput::make('contact_person_phone')
                                    ->label('Alternative contact phone')
                                    ->tel(),
                                KeyValue::make('social_links')
                                    ->label('Social links')
                                    ->keyLabel('Network')
                                    ->valueLabel('URL')
                                    ->keyPlaceholder('facebook')
                                    ->valuePlaceholder('https://')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Registration category')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->columns(2)
                            ->collapsible()
                            ->schema(RegistrationFields::category(requireCategory: false)),

                        Section::make('Statutory registration')
                            ->icon(Heroicon::OutlinedReceiptPercent)
                            ->columns(2)
                            ->collapsible()
                            ->schema([
                                TextInput::make('tpin')
                                    ->label('TPIN')
                                    ->regex('/^\d{10}$/')
                                    ->validationMessages(['regex' => 'The TPIN must be exactly 10 digits.'])
                                    ->unique(ignoreRecord: true)
                                    ->required(),
                                TextInput::make('napsa_reg_number')
                                    ->label('NAPSA registration no.'),
                                TextInput::make('wcfcb_number')
                                    ->label('WCFCB number'),
                                TextInput::make('annual_turnover')
                                    ->label('Annual turnover (exact)')
                                    ->helperText('Older records. New applicants give a bracket above.')
                                    ->numeric()
                                    ->prefix('ZMW'),
                            ]),

                        Section::make('Documents')
                            ->icon(Heroicon::OutlinedPaperClip)
                            ->description('Uploaded by the member. They replace files from their portal.')
                            ->visibleOn(['edit', 'view'])
                            ->schema([
                                View::make('filament.shared.document-list'),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Membership')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                Select::make('user_id')
                                    ->label('Account owner')
                                    ->relationship('user', 'name')
                                    ->searchable(['name', 'email'])
                                    ->preload()
                                    ->required(),
                                TextInput::make('membership_id')
                                    ->label('Member no.')
                                    ->placeholder('Assigned on approval'),
                                Select::make('membership_class')
                                    ->label('Membership type')
                                    ->options(MembershipTier::CLASSES)
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                        if (! $state) {
                                            return;
                                        }
                                        $set('member_type', MembershipTier::CLASSES[$state] ?? $state);
                                        $current = MembershipTier::find($get('membership_tier_id'));
                                        if (! $current || $current->class !== $state) {
                                            $first = MembershipTier::active()->where('class', $state)->first();
                                            $set('membership_tier_id', $first?->id);
                                            $set('member_category', $first?->option_label ?? '');
                                        }
                                    })
                                    ->required(),
                                Select::make('membership_tier_id')
                                    ->label('Membership tier / category')
                                    ->options(function (Get $get): array {
                                        $class = $get('membership_class');
                                        $query = MembershipTier::active();
                                        if ($class) {
                                            $query->where('class', $class);
                                        }

                                        return $query->pluck('name', 'id')->all();
                                    })
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        $tier = $state ? MembershipTier::find($state) : null;
                                        if ($tier) {
                                            $set('membership_class', $tier->class);
                                            $set('member_type', $tier->class_label);
                                            $set('member_category', $tier->option_label);
                                        }
                                    })
                                    ->helperText('Linked to Membership Type. Sets annual fee, delegation cap, and portal entitlements.')
                                    ->required(),
                                TextInput::make('member_type')
                                    ->label('Type label (auto-synced)')
                                    ->readOnly()
                                    ->dehydrated(),
                                TextInput::make('member_category')
                                    ->label('Category label (auto-synced)')
                                    ->readOnly()
                                    ->dehydrated(),
                            ]),

                        Section::make('Listing')
                            ->icon(Heroicon::OutlinedCheckBadge)
                            ->description('Listed automatically when details and payment are both approved.')
                            ->schema([
                                TextInput::make('listing_display')
                                    ->label('Directory listing')
                                    ->formatStateUsing(fn (?BusinessProfile $record): string => $record?->isListed()
                                        ? 'Listed'
                                        : 'Not listed' . ($record ? ': ' . implode('; ', $record->listingBlockers()) : ''))
                                    ->disabled()
                                    ->dehydrated(false),
                                Select::make('status')
                                    ->label('Manual hold')
                                    ->options([
                                        'pending' => 'None (follow approvals)',
                                        'suspended' => 'Suspended',
                                        'deactivated' => 'Deactivated',
                                    ])
                                    ->formatStateUsing(fn (?string $state): string => in_array($state, ['suspended', 'deactivated'], true) ? $state : 'pending')
                                    ->native(false)
                                    ->default('pending')
                                    ->required()
                                    ->helperText('Suspending or deactivating removes the business from the directory regardless of approvals.'),
                                TextInput::make('standing_display')
                                    ->label('Constitutional standing')
                                    ->formatStateUsing(fn (?BusinessProfile $record): string => $record?->standing_label ?? 'Pending')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->helperText('Set automatically from payments. Use the table actions for payment plans or honorary status.'),
                            ]),

                        Section::make('Billing')
                            ->icon(Heroicon::OutlinedBanknotes)
                            ->description('Current subscription year. Normally updated by verified payments.')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextInput::make('annual_fee')
                                    ->label('Annual fee')
                                    ->numeric()
                                    ->prefix('ZMW')
                                    ->default(0)
                                    ->required(),
                                TextInput::make('total_paid')
                                    ->label('Paid')
                                    ->numeric()
                                    ->prefix('ZMW')
                                    ->default(0)
                                    ->required(),
                                TextInput::make('registration_fee')
                                    ->label('Registration fee (one-time)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('ZMW')
                                    ->default(fn (): float => app(\App\Services\ChamberContentService::class)->registrationFee())
                                    ->required()
                                    ->helperText('Charged to every new member. The business is not listed until it is paid.'),
                                TextInput::make('registration_fee_paid')
                                    ->label('Registration fee paid')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('ZMW')
                                    ->default(0)
                                    ->required()
                                    ->helperText('Normally set by verified payments; payments go to this fee first.'),
                                DatePicker::make('last_payment_date')
                                    ->label('Last payment')
                                    ->native(false),
                                DatePicker::make('subscription_expiry')
                                    ->label('Paid up to')
                                    ->native(false),
                            ]),

                        Section::make('Logo')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->collapsible()
                            ->schema([
                                TextInput::make('logo_url')
                                    ->label('Logo URL')
                                    ->url()
                                    ->helperText('Uploaded by the member from their portal.'),
                            ]),
                    ]),
            ]);
    }
}
