<?php

namespace App\Filament\Resources\FixedAssets;

use App\Filament\Resources\FixedAssets\Pages\CreateFixedAsset;
use App\Filament\Resources\FixedAssets\Pages\EditFixedAsset;
use App\Filament\Resources\FixedAssets\Pages\ListFixedAssets;
use App\Filament\Resources\FixedAssets\Pages\ViewFixedAsset;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\BankAccount;
use App\Models\CostCentre;
use App\Models\FixedAsset;
use App\Models\Grant;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class FixedAssetResource extends Resource
{
    protected static ?string $model = FixedAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = 'Registers';

    protected static ?int $navigationSort = 61;

    protected static ?string $navigationLabel = 'Asset register';

    protected static ?string $modelLabel = 'asset';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function categoryOptions(): array
    {
        return collect(FixedAsset::CATEGORIES)->map(fn ($c) => $c[0])->all();
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?FixedAsset $record) => $record?->isPosted() ?? false;

        return $schema->columns(1)->components([
            Section::make('Asset')->columns(3)->schema([
                TextInput::make('name')->required()->maxLength(255)->columnSpan(2),
                Select::make('category')->options(self::categoryOptions())->required()->default('office_equipment')->live()
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        [, $method, $life, $rate] = FixedAsset::CATEGORIES[$state] ?? FixedAsset::CATEGORIES['other'];
                        $set('method', $method);
                        $set('useful_life_years', $life);
                        $set('rate', $rate);
                    }),
                TextInput::make('serial_number')->label('Serial / registration no.'),
                TextInput::make('location'),
                TextInput::make('custodian')->label('Held by'),
                TextInput::make('supplier'),
                Select::make('cost_centre_id')->label('Cost centre')->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} · {$c->name}"]))
                    ->searchable()->helperText('Depreciation is charged here (Administration if blank).'),
                Select::make('grant_id')->label('Funded by grant')->options(fn () => Grant::orderBy('title')->pluck('title', 'id'))->searchable(),
                Textarea::make('description')->columnSpanFull()->rows(2),
            ]),
            Section::make('Cost and depreciation')->columns(3)->schema([
                DatePicker::make('acquired_on')->label('Bought on')->required()->native(false)->default(now())->disabled($locked),
                TextInput::make('cost')->label('Cost (ZMW)')->numeric()->minValue(0.01)->required()->disabled($locked),
                TextInput::make('residual_value')->label('Residual value (ZMW)')->numeric()->minValue(0)->default(0),
                Select::make('method')->options(FixedAsset::METHODS)->default('straight_line')->required()->live(),
                TextInput::make('useful_life_years')->label('Useful life (years)')->numeric()->minValue(0.5)->default(5)
                    ->visible(fn (Get $get) => $get('method') === 'straight_line')->required(fn (Get $get) => $get('method') === 'straight_line'),
                TextInput::make('rate')->label('Rate (% a year)')->numeric()->minValue(1)->maxValue(99)
                    ->visible(fn (Get $get) => $get('method') === 'reducing_balance')->required(fn (Get $get) => $get('method') === 'reducing_balance'),
            ]),
            Section::make('How it came into the books')->columns(3)->disabled($locked)
                ->description(fn (?FixedAsset $record) => $record?->isPosted() ? 'Locked: the asset has been posted to the books.' : null)
                ->schema([
                    Radio::make('acquisition_source')->hiddenLabel()->options(FixedAsset::SOURCES)->default('existing')->required()->live()->columnSpanFull(),
                    Select::make('bank_account_id')->label('Paid from')
                        ->options(fn () => BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($b) => [$b->id => $b->label()]))
                        ->visible(fn (Get $get) => $get('acquisition_source') === 'bank')->required(fn (Get $get) => $get('acquisition_source') === 'bank'),
                    DatePicker::make('opening_date')->label('Books start on')->native(false)->default(now()->subYear()->endOfYear())
                        ->helperText('Date of the opening balances, e.g. last audited year end.')
                        ->visible(fn (Get $get) => $get('acquisition_source') === 'opening'),
                    TextInput::make('opening_accumulated_depreciation')->label('Depreciation to that date (ZMW)')->numeric()->minValue(0)
                        ->helperText('From the last audited accounts. Leave blank to work it out from the method.')
                        ->visible(fn (Get $get) => $get('acquisition_source') === 'opening'),
                ]),
            Section::make('Insurance')->columns(4)->schema([
                TextInput::make('insurer'),
                TextInput::make('policy_number'),
                TextInput::make('insured_value')->label('Insured value (ZMW)')->numeric()->minValue(0),
                DatePicker::make('insurance_expires_on')->label('Cover expires')->native(false),
            ]),
            Textarea::make('notes')->rows(2),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = fn ($v) => 'ZMW ' . number_format((float) $v, 2);

        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextEntry::make('tag'),
                TextEntry::make('category')->formatStateUsing(fn ($state, FixedAsset $r) => $r->categoryLabel()),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => FixedAsset::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === FixedAsset::ACTIVE ? 'success' : 'gray'),
                TextEntry::make('serial_number')->label('Serial / reg. no.')->placeholder('-'),
                TextEntry::make('location')->placeholder('-'),
                TextEntry::make('custodian')->label('Held by')->placeholder('-'),
                TextEntry::make('supplier')->placeholder('-'),
                TextEntry::make('grant.title')->label('Funded by grant')->placeholder('-'),
            ]),
            Section::make('Value')->columns(4)->schema([
                TextEntry::make('acquired_on')->label('Bought on')->date('d M Y'),
                TextEntry::make('cost')->formatStateUsing($money),
                TextEntry::make('accumulated')->label('Accumulated depreciation')->state(fn (FixedAsset $r) => $r->accumulatedDepreciation())->formatStateUsing($money),
                TextEntry::make('nbv')->label('Book value')->state(fn (FixedAsset $r) => $r->bookValue())->formatStateUsing($money)->weight('bold'),
                TextEntry::make('method')->formatStateUsing(fn ($state, FixedAsset $r) => match ($state) {
                    'straight_line' => 'Straight line over ' . rtrim(rtrim((string) $r->useful_life_years, '0'), '.') . ' years',
                    'reducing_balance' => 'Reducing balance at ' . rtrim(rtrim((string) $r->rate, '0'), '.') . '% a year',
                    default => FixedAsset::METHODS[$state] ?? $state,
                }),
                TextEntry::make('residual_value')->formatStateUsing($money),
                TextEntry::make('acquisition_source')->label('Into the books')->formatStateUsing(fn ($state) => str($state === 'existing' ? 'Already in the books' : (FixedAsset::SOURCES[$state] ?? $state))->before(' ('))
                    ->url(fn (FixedAsset $r) => $r->acquisition_journal_entry_id ? JournalEntryResource::getUrl('view', ['record' => $r->acquisition_journal_entry_id]) : null),
                TextEntry::make('disposal')->label('Disposed')->visible(fn (FixedAsset $r) => $r->status !== FixedAsset::ACTIVE)
                    ->state(fn (FixedAsset $r) => $r->disposed_on?->format('d M Y') . ($r->disposal_proceeds > 0 ? ' · sold for ' . $money($r->disposal_proceeds) : ' · written off') . ($r->disposal_reason ? " · {$r->disposal_reason}" : ''))
                    ->url(fn (FixedAsset $r) => $r->disposal_journal_entry_id ? JournalEntryResource::getUrl('view', ['record' => $r->disposal_journal_entry_id]) : null),
            ]),
            Section::make('Insurance')->columns(4)->schema([
                TextEntry::make('insurer')->placeholder('Not insured'),
                TextEntry::make('policy_number')->placeholder('-'),
                TextEntry::make('insured_value')->formatStateUsing($money)->placeholder('-'),
                TextEntry::make('insurance_expires_on')->label('Cover expires')->date('d M Y')->placeholder('-')
                    ->color(fn (FixedAsset $r) => match ($r->insuranceState()) { 'expired' => 'danger', 'due' => 'warning', default => null }),
            ]),
            Section::make('Depreciation charged')->collapsible()->schema([
                TextEntry::make('opening_accumulated_depreciation')->label('Brought forward at opening')->formatStateUsing($money)
                    ->visible(fn (FixedAsset $r) => (float) $r->opening_accumulated_depreciation > 0),
                RepeatableEntry::make('charges')->hiddenLabel()->placeholder('None yet.')
                    ->table([
                        RepeatableEntry\TableColumn::make('To'),
                        RepeatableEntry\TableColumn::make('Amount')->alignment('end'),
                        RepeatableEntry\TableColumn::make('Entry'),
                    ])
                    ->schema([
                        TextEntry::make('period_end')->date('d M Y'),
                        TextEntry::make('amount')->formatStateUsing($money)->alignEnd(),
                        TextEntry::make('journalEntry.number')->url(fn ($record) => $record->journal_entry_id ? JournalEntryResource::getUrl('view', ['record' => $record->journal_entry_id]) : null),
                    ]),
            ]),
            TextEntry::make('notes')->placeholder('-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('tag')
            ->columns([
                TextColumn::make('tag')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->weight('semibold')->wrap()
                    ->description(fn (FixedAsset $r) => collect([$r->categoryLabel(), $r->location])->filter()->implode(' · ')),
                TextColumn::make('acquired_on')->label('Bought')->date('M Y')->sortable(),
                TextColumn::make('cost')->money('ZMW')->alignEnd()->sortable(),
                TextColumn::make('nbv')->label('Book value')->money('ZMW')->alignEnd()->state(fn (FixedAsset $r) => $r->bookValue()),
                TextColumn::make('insurance_expires_on')->label('Insured to')->date('d M Y')->placeholder('-')->sortable()
                    ->color(fn (FixedAsset $r) => match ($r->insuranceState()) { 'expired' => 'danger', 'due' => 'warning', default => null }),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => FixedAsset::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === FixedAsset::ACTIVE ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('category')->options(self::categoryOptions()),
                SelectFilter::make('cost_centre_id')->label('Cost centre')->relationship('costCentre', 'code'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()->visible(fn (FixedAsset $r) => $r->status === FixedAsset::ACTIVE)]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFixedAssets::route('/'),
            'create' => CreateFixedAsset::route('/create'),
            'view' => ViewFixedAsset::route('/{record}'),
            'edit' => EditFixedAsset::route('/{record}/edit'),
        ];
    }
}
