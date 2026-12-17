<?php

namespace App\Filament\Resources\ChamberEvents\Schemas;

use App\Models\ChamberEvent;
use App\Models\EventTicketType;
use App\Models\MembershipTier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * One form for news posts and events. "What is this?" decides the rest:
 * - News: date, description, link (as before).
 * - Chamber event: schedule, venue, who may attend, tickets, agenda.
 * - Partner event: schedule, venue and the organiser's own registration link.
 */
class ChamberEventForm
{
    public static function configure(Schema $schema): Schema
    {
        $isNews = fn (Get $get): bool => ($get('kind') ?? ChamberEvent::KIND_NEWS) === ChamberEvent::KIND_NEWS;
        $isChamber = fn (Get $get): bool => $get('kind') === ChamberEvent::KIND_CHAMBER;
        $isPartner = fn (Get $get): bool => $get('kind') === ChamberEvent::KIND_PARTNER;
        $tz = ChamberEvent::TZ;

        return $schema
            ->columns(3)
            ->components([
                Section::make('What is this?')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->columnSpanFull()
                    ->schema([
                        ToggleButtons::make('kind')
                            ->hiddenLabel()
                            ->options(ChamberEvent::KINDS)
                            ->icons([
                                ChamberEvent::KIND_NEWS => Heroicon::OutlinedNewspaper,
                                ChamberEvent::KIND_CHAMBER => Heroicon::OutlinedTicket,
                                ChamberEvent::KIND_PARTNER => Heroicon::OutlinedUserGroup,
                            ])
                            ->default(ChamberEvent::KIND_NEWS)
                            ->inline()
                            ->live()
                            ->required(),
                    ]),

                Section::make('Details')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Category')
                            ->options([
                                'News' => 'News',
                                'Workshop' => 'Workshop',
                                'Expo' => 'Expo',
                                'Networking' => 'Networking',
                                'Conference' => 'Conference',
                                'Training' => 'Training',
                                'Meeting' => 'Meeting',
                                'AGM' => 'AGM',
                                'Dinner' => 'Dinner / Gala',
                                'Forum' => 'Business forum',
                            ])
                            ->native(false)
                            ->searchable()
                            ->required(),
                        TextInput::make('external_link')
                            ->label('Info link')
                            ->url()
                            ->prefixIcon(Heroicon::OutlinedLink)
                            ->placeholder('https://')
                            ->visible($isNews),

                        // News keeps plain dates.
                        DatePicker::make('event_date')
                            ->label('Date')
                            ->native(false)
                            ->required($isNews)
                            ->visible($isNews),
                        DatePicker::make('event_end_date')
                            ->label('Ends')
                            ->native(false)
                            ->afterOrEqual('event_date')
                            ->helperText('Leave blank for a one-day item.')
                            ->visible($isNews),

                        // Events have times (entered and shown in Livingstone time).
                        DateTimePicker::make('starts_at')
                            ->label('Starts')
                            ->native(false)
                            ->seconds(false)
                            ->timezone($tz)
                            ->required(fn (Get $get) => ! $isNews($get))
                            ->visible(fn (Get $get) => ! $isNews($get)),
                        DateTimePicker::make('ends_at')
                            ->label('Ends')
                            ->native(false)
                            ->seconds(false)
                            ->timezone($tz)
                            ->after('starts_at')
                            ->visible(fn (Get $get) => ! $isNews($get)),
                        TextInput::make('venue')
                            ->maxLength(255)
                            ->prefixIcon(Heroicon::OutlinedMapPin)
                            ->visible(fn (Get $get) => ! $isNews($get)),
                        TextInput::make('venue_map_url')
                            ->label('Map link')
                            ->url()
                            ->placeholder('https://maps.google.com/…')
                            ->visible(fn (Get $get) => ! $isNews($get)),

                        Textarea::make('description')
                            ->required()
                            ->rows(6)
                            ->columnSpanFull(),
                    ]),

                Section::make('Cover image')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('image_url')
                            ->hiddenLabel()
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('events')
                            ->maxSize(4096)
                            ->helperText('Landscape image, up to 4 MB.'),
                    ]),

                Section::make('Partner organisation')
                    ->description('The organiser runs registration and tickets. LiVCCI promotes the event and collects "I\'m going" sign-ups for reminders.')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible($isPartner)
                    ->schema([
                        TextInput::make('partner_name')->label('Organiser')->required($isPartner)->maxLength(255),
                        TextInput::make('partner_registration_url')->label('Their registration link')->url()->placeholder('https://'),
                        TextInput::make('partner_contact')->label('Enquiries (phone / email)')->maxLength(255),
                        FileUpload::make('partner_logo')->label('Logo')->image()->disk('public')->directory('events/partners')->maxSize(2048),
                    ]),

                Section::make('Who can register')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible($isChamber)
                    ->schema([
                        Select::make('audience')
                            ->options(ChamberEvent::AUDIENCES)
                            ->default(ChamberEvent::AUDIENCE_PUBLIC)
                            ->native(false)
                            ->live()
                            ->required($isChamber)
                            ->helperText('Public events need no account. Members-only and selected events ask people to sign in.'),
                        Select::make('rsvp_status')
                            ->label('Registration')
                            ->options(ChamberEvent::RSVP_STATUSES)
                            ->default(ChamberEvent::RSVP_DRAFT)
                            ->native(false)
                            ->required($isChamber),
                        Select::make('eligible_tier_ids')
                            ->label('Membership tiers invited')
                            ->multiple()
                            ->options(fn () => MembershipTier::orderBy('sort')->pluck('name', 'id')->all())
                            ->helperText('Leave empty for all tiers.')
                            ->visible(fn (Get $get) => $get('audience') === ChamberEvent::AUDIENCE_SELECTED),
                        Toggle::make('require_good_standing')
                            ->label('Paid-up members only')
                            ->helperText('Only businesses in good standing (or honorary) can register.')
                            ->visible(fn (Get $get) => $get('audience') === ChamberEvent::AUDIENCE_SELECTED)
                            ->inline(false),
                        Grid::make(4)->columnSpanFull()->schema([
                            DateTimePicker::make('rsvp_opens_at')->label('Opens')->native(false)->seconds(false)->timezone($tz)->helperText('Blank: now'),
                            DateTimePicker::make('rsvp_closes_at')->label('Closes')->native(false)->seconds(false)->timezone($tz)->helperText('Blank: when the event ends'),
                            TextInput::make('capacity')->numeric()->minValue(1)->helperText('Blank: unlimited'),
                            TextInput::make('per_business_limit')->label('Member seats per business')->numeric()->minValue(1)
                                ->helperText('Optional override. Leave blank to use each member\'s tier delegation limit.'),
                        ]),
                        Toggle::make('waitlist_enabled')
                            ->label('Waitlist when full (free tickets only)')
                            ->inline(false),
                        TextInput::make('print_fee')
                            ->label('Office print fee per ticket')
                            ->numeric()
                            ->prefix('K')
                            ->placeholder(number_format(ChamberEvent::DEFAULT_PRINT_FEE, 2)),
                    ]),

                Section::make('Tickets')
                    ->description('Add one free ticket for a free event. Restrict a ticket to members to offer member pricing on a public event.')
                    ->icon(Heroicon::OutlinedTicket)
                    ->columnSpanFull()
                    ->visible($isChamber)
                    ->schema([
                        Repeater::make('ticketTypes')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort')
                            ->defaultItems(1)
                            ->minItems(fn (Get $get) => $get('kind') === ChamberEvent::KIND_CHAMBER ? 1 : 0)
                            ->addActionLabel('Add ticket type')
                            ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null)
                                ? $state['name'] . ' · ' . ((float) ($state['price'] ?? 0) > 0 ? 'K' . number_format((float) $state['price'], 2) : 'Free')
                                : null)
                            ->collapsible()
                            ->columns(4)
                            ->schema([
                                TextInput::make('name')->required()->placeholder('Standard, Member, VIP…')->columnSpan(2),
                                TextInput::make('price')->numeric()->minValue(0)->prefix('K')->default(0)->required(),
                                TextInput::make('quantity')->numeric()->minValue(1)->placeholder('No limit'),
                                Select::make('audience_restriction')
                                    ->label('Who can buy')
                                    ->options(EventTicketType::RESTRICTIONS)
                                    ->placeholder('Anyone invited to the event')
                                    ->native(false)
                                    ->live()
                                    ->columnSpan(2),
                                Select::make('eligible_tier_ids')
                                    ->label('Eligible membership tiers')
                                    ->multiple()
                                    ->options(fn () => MembershipTier::active()->pluck('name', 'id')->all())
                                    ->visible(fn (Get $get) => $get('audience_restriction') === EventTicketType::RESTRICT_TIERS)
                                    ->required(fn (Get $get) => $get('audience_restriction') === EventTicketType::RESTRICT_TIERS)
                                    ->columnSpan(2),
                                DateTimePicker::make('sales_start_at')->label('On sale from')->native(false)->seconds(false)->timezone($tz),
                                DateTimePicker::make('sales_end_at')->label('On sale until')->native(false)->seconds(false)->timezone($tz),
                                TextInput::make('description')->placeholder('What is included (optional)')->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Agenda')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->columnSpanFull()
                    ->collapsible()
                    ->visible(fn (Get $get) => ! $isNews($get))
                    ->schema([
                        Repeater::make('sessions')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort')
                            ->defaultItems(0)
                            ->addActionLabel('Add agenda item')
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->collapsible()
                            ->columns(4)
                            ->schema([
                                DateTimePicker::make('starts_at')->label('From')->native(false)->seconds(false)->timezone($tz),
                                DateTimePicker::make('ends_at')->label('To')->native(false)->seconds(false)->timezone($tz),
                                TextInput::make('title')->required()->columnSpan(2),
                                TextInput::make('speaker')->placeholder('Speaker / facilitator')->columnSpan(2),
                                TextInput::make('location')->placeholder('Room (optional)')->columnSpan(2),
                                Textarea::make('description')->rows(2)->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
