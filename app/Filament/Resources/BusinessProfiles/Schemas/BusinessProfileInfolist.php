<?php

namespace App\Filament\Resources\BusinessProfiles\Schemas;

use App\Models\BusinessProfile;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BusinessProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Approvals')
                    ->description('A business is listed in the directory only when both are approved.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpanFull()
                    ->schema([
                        View::make('filament.shared.approval-steps')->viewData(['audience' => 'admin']),
                    ]),

                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make()
                            ->columns(4)
                            ->schema([
                                ImageEntry::make('logo_url')
                                    ->hiddenLabel()
                                    ->circular()
                                    ->imageSize(64)
                                    ->defaultImageUrl(fn (BusinessProfile $record): string => \App\Support\Initials::avatar($record->company_name)),
                                Group::make()
                                    ->columnSpan(3)
                                    ->schema([
                                        TextEntry::make('company_name')
                                            ->hiddenLabel()
                                            ->size('lg')
                                            ->weight('bold'),
                                        TextEntry::make('short_description')
                                            ->hiddenLabel()
                                            ->color('gray'),
                                        TextEntry::make('business_activities')
                                            ->hiddenLabel()
                                            ->badge()
                                            ->color('info')
                                            ->placeholder('No activities listed'),
                                    ]),
                            ]),

                        Section::make('Documents')
                            ->icon(Heroicon::OutlinedPaperClip)
                            ->description('Check these before approving the business details.')
                            ->schema([
                                View::make('filament.shared.document-list'),
                            ]),

                        Section::make('Contacts')
                            ->icon(Heroicon::OutlinedPhone)
                            ->columns(2)
                            ->schema([
                                TextEntry::make('contact_email')->label('Email')->icon(Heroicon::OutlinedEnvelope)->copyable(),
                                TextEntry::make('phone')->label('Telephone')->icon(Heroicon::OutlinedPhone)->copyable(),
                                TextEntry::make('website_url')->label('Website')->url(fn ($state) => $state, true)->placeholder('—'),
                                TextEntry::make('address')->label('Address')->placeholder('—'),
                                TextEntry::make('owner_director_name')->label('Primary contact')
                                    ->helperText(fn (BusinessProfile $record): ?string => collect([$record->contact_role, $record->owner_director_phone])->filter()->implode(' · ') ?: null)
                                    ->placeholder('—'),
                                TextEntry::make('contact_person_name')->label('Alternative contact')
                                    ->helperText(fn (BusinessProfile $record): ?string => $record->contact_person_phone)
                                    ->placeholder('—'),
                            ]),

                        Section::make('Registration')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->columns(3)
                            ->schema([
                                TextEntry::make('registration_category_label')->label('Category')->placeholder('Not set')->columnSpan(2),
                                TextEntry::make('is_tourism')->label('Tourism')->formatStateUsing(fn ($state): string => $state ? 'Yes (ZTA licence)' : 'No'),
                                TextEntry::make('tpin')->label('TPIN')->copyable(),
                                TextEntry::make('pacra_reg_no')->label('PACRA')->placeholder('—'),
                                TextEntry::make('business_reg_number')->label('Registration no.')->placeholder('—')
                                    ->visible(fn (BusinessProfile $record): bool => filled($record->business_reg_number)),
                                TextEntry::make('napsa_reg_number')->label('NAPSA')->placeholder('—'),
                                TextEntry::make('wcfcb_number')->label('WCFCB')->placeholder('—'),
                                TextEntry::make('number_of_employees')->label('Employees')->numeric()->placeholder('—'),
                                TextEntry::make('turnover_bracket')->label('Turnover')
                                    ->formatStateUsing(fn (?string $state): string => \App\Support\ApplicationRequirements::TURNOVER_BRACKETS[$state] ?? (string) $state)
                                    ->placeholder(fn (BusinessProfile $record): string => $record->annual_turnover ? 'ZMW ' . number_format((float) $record->annual_turnover) : '—'),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Membership')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                TextEntry::make('standing')
                                    ->label('Standing')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => BusinessProfile::STANDINGS[$state] ?? (string) $state)
                                    ->color(fn (?string $state): string => match ($state) {
                                        BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY => 'success',
                                        BusinessProfile::STANDING_SUSPENDED, BusinessProfile::STANDING_TERMINATED => 'danger',
                                        default => 'warning',
                                    }),
                                TextEntry::make('membershipTier.name')
                                    ->label('Category')
                                    ->helperText(fn (BusinessProfile $record): ?string => $record->membershipTier?->employee_band)
                                    ->placeholder(fn (BusinessProfile $record): ?string => $record->member_category),
                                TextEntry::make('membership_id')->label('Member no.')->placeholder('Not assigned'),
                                TextEntry::make('industry_sector')->label('Sector'),
                                IconEntry::make('can_vote')
                                    ->label('Can vote (9.1)')
                                    ->boolean()
                                    ->state(fn (BusinessProfile $record): bool => $record->canVote()),
                                IconEntry::make('can_contest_board')
                                    ->label('Can stand for the Board (10.1.4)')
                                    ->boolean()
                                    ->state(fn (BusinessProfile $record): bool => $record->canContestBoard()),
                            ]),

                        Section::make('Fees & dates')
                            ->icon(Heroicon::OutlinedBanknotes)
                            ->schema([
                                View::make('filament.shared.fee-summary'),
                                TextEntry::make('last_payment_date')->label('Last payment')->date('j M Y')->placeholder('—')->inlineLabel(),
                                TextEntry::make('payment_plan_until')->label('Payment plan to')->date('j M Y')->inlineLabel()
                                    ->visible(fn (BusinessProfile $record): bool => $record->payment_plan_until !== null),
                                TextEntry::make('reinstatement_deadline')->label('Reinstate by')->date('j M Y')->color('danger')->inlineLabel()
                                    ->visible(fn (BusinessProfile $record): bool => $record->reinstatement_deadline !== null),
                            ]),

                        Section::make('Record')
                            ->icon(Heroicon::OutlinedClock)
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                TextEntry::make('user.name')->label('Account owner')->helperText(fn (BusinessProfile $record): ?string => $record->user?->email),
                                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                                TextEntry::make('created_at')->label('Registered')->dateTime('j M Y, H:i'),
                                TextEntry::make('updated_at')->label('Last updated')->since(),
                            ]),
                    ]),
            ]);
    }
}
