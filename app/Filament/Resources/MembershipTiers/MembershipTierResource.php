<?php

namespace App\Filament\Resources\MembershipTiers;

use App\Filament\Resources\MembershipTiers\Pages\CreateMembershipTier;
use App\Filament\Resources\MembershipTiers\Pages\EditMembershipTier;
use App\Filament\Resources\MembershipTiers\Pages\ListMembershipTiers;
use App\Models\MembershipTier;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class MembershipTierResource extends Resource
{
    protected static ?string $model = MembershipTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Governance';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Membership Tiers & Fees';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tier')
                ->description('Value-based membership tiers (Constitution 1.2, 7.1). Annual subscriptions are fixed by the AGM (16.2.2).')
                ->columns(2)
                ->schema([
                    Select::make('class')
                        ->options(MembershipTier::CLASSES)
                        ->required(),
                    TextInput::make('code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->helperText('Stable identifier, e.g. tier-0, tier-1, tier-2, tier-3, tier-4.'),
                    TextInput::make('name')->required(),
                    TextInput::make('annual_fee')
                        ->label('Annual subscription (ZMW)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    TextInput::make('employee_band')->placeholder('e.g. 11 - 50 employees'),
                    TextInput::make('sort')->numeric()->default(0),
                    TextInput::make('min_employees')->numeric()->minValue(0),
                    TextInput::make('max_employees')->numeric()->minValue(0)->helperText('Leave empty for no upper limit.'),
                    Textarea::make('description')->columnSpanFull(),
                    TagsInput::make('benefits')
                        ->placeholder('Add a benefit and press Enter')
                        ->columnSpanFull(),
                    Toggle::make('has_voting_rights')->default(true),
                    Toggle::make('board_eligible')->default(true),
                    Toggle::make('is_active')->default(true),
                ]),

            Section::make('Entitlements & System Limits')
                ->description('Controls event delegation capacity, opportunity posting quotas, directory placement, and gated portal features.')
                ->columns(3)
                ->schema([
                    TextInput::make('max_event_delegates')
                        ->label('Max delegates per event')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Leave empty for no default cap.'),
                    TextInput::make('max_active_opportunities')
                        ->label('Max active opportunities')
                        ->numeric()
                        ->minValue(0)
                        ->helperText('Leave empty for unlimited; 0 disables posting.'),
                    TextInput::make('max_business_profiles')
                        ->label('Max business profiles per account')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->default(1)
                        ->required()
                        ->helperText('How many businesses a member on this tier may list under one login.'),
                    Select::make('directory_placement')
                        ->label('Directory placement')
                        ->options(MembershipTier::DIRECTORY_PLACEMENTS)
                        ->default(MembershipTier::PLACEMENT_STANDARD)
                        ->required(),
                    CheckboxList::make('features')
                        ->label('Unlocked features & services')
                        ->options(MembershipTier::FEATURES)
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('class')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => MembershipTier::CLASSES[$state] ?? $state),
                TextColumn::make('employee_band'),
                TextColumn::make('annual_fee')->money('ZMW')->sortable(),
                TextColumn::make('max_business_profiles')
                    ->label('Businesses')
                    ->alignCenter(),
                TextColumn::make('max_event_delegates')
                    ->label('Delegates')
                    ->placeholder('-')
                    ->alignCenter(),
                TextColumn::make('directory_placement')
                    ->label('Directory')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'standard'))
                    ->color(fn (?string $state) => match ($state) {
                        'anchor' => 'warning',
                        'featured' => 'info',
                        'partner' => 'success',
                        default => 'gray',
                    }),
                IconColumn::make('has_voting_rights')->boolean()->label('Votes'),
                IconColumn::make('board_eligible')->boolean()->label('Board'),
                TextColumn::make('business_profiles_count')->counts('businessProfiles')->label('Members'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipTiers::route('/'),
            'create' => CreateMembershipTier::route('/create'),
            'edit' => EditMembershipTier::route('/{record}/edit'),
        ];
    }
}
