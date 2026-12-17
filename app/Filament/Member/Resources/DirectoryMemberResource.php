<?php

namespace App\Filament\Member\Resources;

use App\Filament\Member\Resources\DirectoryMemberResource\Pages\ListDirectoryMembers;
use App\Filament\Member\Resources\DirectoryMemberResource\Pages\ViewDirectoryMember;
use App\Models\BusinessProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DirectoryMemberResource extends Resource
{
    protected static ?string $model = BusinessProfile::class;

    protected static ?string $slug = 'member-directory';

    protected static ?string $navigationLabel = 'Member Directory';

    protected static ?string $modelLabel = 'Member';

    protected static ?string $pluralModelLabel = 'Member Directory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Network';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('membershipTier')
            ->where('status', 'approved')
            ->orderByRaw("COALESCE((SELECT CASE directory_placement WHEN 'anchor' THEN 1 WHEN 'featured' THEN 2 WHEN 'partner' THEN 3 ELSE 4 END FROM membership_tiers WHERE membership_tiers.id = business_profiles.membership_tier_id), 4)")
            ->orderBy('company_name');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('company_name')->label('Company Name'),
            TextEntry::make('industry_sector')->label('Sector')->badge(),
            TextEntry::make('membershipTier.name')->label('Membership Tier')->placeholder(fn (BusinessProfile $record) => $record->member_type)->badge()->color('info'),
            TextEntry::make('contact_email')->label('Email'),
            TextEntry::make('phone')->label('Phone'),
            TextEntry::make('website_url')->label('Website'),
            TextEntry::make('address')->label('Address')->columnSpanFull(),
            TextEntry::make('short_description')->label('About')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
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
                                ->searchable()
                                ->sortable()
                                ->weight('bold')
                                ->size('md'),
                            TextColumn::make('industry_sector')
                                ->searchable()
                                ->color('gray')
                                ->size('xs'),
                            TextColumn::make('membershipTier.directory_placement')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                                    'anchor' => 'Anchor Member',
                                    'featured' => 'Featured Member',
                                    'partner' => 'Institutional Partner',
                                    default => null,
                                })
                                ->color(fn (?string $state): string => match ($state) {
                                    'anchor' => 'warning',
                                    'featured' => 'info',
                                    'partner' => 'success',
                                    default => 'gray',
                                })
                                ->visible(fn (?BusinessProfile $record): bool => in_array($record?->directoryPlacement(), ['anchor', 'featured', 'partner'], true)),
                        ])->space(1),
                    ]),
                    TextColumn::make('short_description')
                        ->limit(110)
                        ->color('gray')
                        ->size('sm'),
                    Stack::make([
                        TextColumn::make('contact_email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->searchable()
                            ->size('xs')
                            ->color('gray'),
                        TextColumn::make('phone')
                            ->icon(Heroicon::OutlinedPhone)
                            ->size('xs')
                            ->color('gray'),
                        TextColumn::make('address')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->limit(50)
                            ->size('xs')
                            ->color('gray'),
                    ])->space(1),
                ])->space(3),
            ])
            ->filters([
                SelectFilter::make('industry_sector')
                    ->label('Sector')
                    ->options([
                        'Tourism & Hospitality' => 'Tourism & Hospitality',
                        'Trade & Commerce' => 'Trade & Commerce',
                        'Financial Services' => 'Financial Services',
                        'Construction & Engineering' => 'Construction & Engineering',
                        'Agriculture & Manufacturing' => 'Agriculture & Manufacturing',
                        'Cooperatives & Social Enterprise' => 'Cooperatives & Social Enterprise',
                        'IT & Creative Media' => 'IT & Creative Media',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View Profile')
                    ->button(),
                Action::make('contact')
                    ->label('Email')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->button()
                    ->color('gray')
                    ->visible(fn (BusinessProfile $record): bool => ! blank($record->contact_email))
                    ->url(fn (BusinessProfile $record): string => 'mailto:' . $record->contact_email),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDirectoryMembers::route('/'),
            'view' => ViewDirectoryMember::route('/{record}'),
        ];
    }
}
