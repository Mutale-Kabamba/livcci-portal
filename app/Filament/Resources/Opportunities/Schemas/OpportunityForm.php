<?php

namespace App\Filament\Resources\Opportunities\Schemas;

use App\Models\BusinessProfile;
use App\Models\Opportunity;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Shared by the admin resource and the member "My Opportunities" resource.
 * Members pick one of their own businesses; admins may post for any organisation.
 */
class OpportunityForm
{
    public static function configure(Schema $schema, bool $forMember = false): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Opportunity')
                    ->icon(Heroicon::OutlinedBriefcase)
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        Select::make('type')
                            ->options(Opportunity::TYPES)
                            ->native(false)
                            ->default('job')
                            ->required(),
                        TextInput::make('location')
                            ->placeholder('Livingstone, or Remote')
                            ->maxLength(120),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160)
                            ->placeholder('e.g. Sales Assistant, Graduate Internship 2027')
                            ->columnSpanFull(),
                        ...self::organisationFields($forMember),
                        Textarea::make('description')
                            ->label('Details')
                            ->required()
                            ->rows(10)
                            ->helperText('Role or award, requirements, how to apply. Leave a blank line between paragraphs.')
                            ->columnSpanFull(),
                    ]),

                Section::make('How to apply')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->columnSpan(1)
                    ->schema([
                        DatePicker::make('deadline')
                            ->label('Closing date')
                            ->native(false)
                            ->minDate(fn (?Opportunity $record) => $record?->deadline?->isPast() ? null : today())
                            ->helperText('The post is hidden after this date. Leave blank if it stays open.'),
                        TextInput::make('apply_url')
                            ->label('Application link')
                            ->url()
                            ->placeholder('https://')
                            ->prefixIcon(Heroicon::OutlinedLink)
                            ->requiredWithout('apply_email')
                            ->validationMessages(['required_without' => 'Give an application link or an email address.']),
                        TextInput::make('apply_email')
                            ->label('…or application email')
                            ->email()
                            ->prefixIcon(Heroicon::OutlinedEnvelope)
                            ->requiredWithout('apply_url')
                            ->validationMessages(['required_without' => 'Give an application link or an email address.']),
                        FileUpload::make('image_path')
                            ->label('Image (optional)')
                            ->image()
                            ->disk('public')
                            ->directory('opportunities')
                            ->maxSize(4096),
                    ]),
            ]);
    }

    private static function organisationFields(bool $forMember): array
    {
        if ($forMember) {
            return [
                Select::make('business_profile_id')
                    ->label('Posting business')
                    ->options(fn () => BusinessProfile::where('user_id', auth()->id())->orderBy('company_name')->pluck('company_name', 'id'))
                    ->native(false)
                    ->required()
                    ->columnSpanFull(),
            ];
        }

        return [
            Select::make('business_profile_id')
                ->label('Member business (optional)')
                ->relationship('business', 'company_name')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                    if ($state && blank($get('organisation'))) {
                        $set('organisation', BusinessProfile::find($state)?->company_name);
                    }
                }),
            TextInput::make('organisation')
                ->label('Organisation shown')
                ->required()
                ->maxLength(160)
                ->placeholder('LiVCCI, or the employer / funder'),
        ];
    }
}
