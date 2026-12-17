<?php

namespace App\Filament\Resources\Accounts;

use App\Filament\Resources\Accounts\Pages\ManageAccounts;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\Account;
use App\Services\Finance\LedgerService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 12;

    protected static ?string $navigationLabel = 'Chart of accounts';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Account $record) => $record && ($record->system_key || $record->lines()->exists());

        return $schema->columns(2)->components([
            TextInput::make('code')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('type')->options(Account::TYPES)->required()->live()
                ->disabled($locked)
                ->helperText(fn (?Account $record) => $locked($record) ? 'Used by automatic postings or has postings: the type is fixed.' : null),
            TextInput::make('subtype')->placeholder('e.g. bank, receivable, events')->maxLength(40),
            Toggle::make('is_dues')->label('Membership (dues) income')
                ->helperText('Off = non-dues income, which counts toward the 45% self-funding target.')
                ->visible(fn (Get $get) => $get('type') === 'income'),
            Toggle::make('is_active')->label('Active')->default(true),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->paginated([50, 100, 'all'])
            ->defaultPaginationPageOption(100)
            ->columns([
                TextColumn::make('code')->sortable()->searchable()->weight('semibold'),
                TextColumn::make('name')->searchable()->description(fn (Account $record) => $record->description),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Account::TYPES[$state] ?? $state)
                    ->color(fn ($state) => Account::TYPE_COLORS[$state] ?? 'gray'),
                IconColumn::make('is_dues')->label('Dues')->boolean()->trueIcon(Heroicon::OutlinedUserGroup)->falseIcon(null)->alignCenter(),
                TextColumn::make('balance')->label('Balance')->alignEnd()
                    ->state(fn (Account $record) => app(LedgerService::class)->balance($record))
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),
                IconColumn::make('system_key')->label('System')->tooltip('Used by automatic postings')
                    ->icon(fn ($state) => $state ? Heroicon::OutlinedCog6Tooth : null)->alignCenter(),
                IconColumn::make('is_active')->label('Active')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('type')->options(Account::TYPES),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                Action::make('ledger')->label('Ledger')->icon(Heroicon::OutlinedBookOpen)->color('gray')
                    ->url(fn (Account $record) => JournalEntryResource::getUrl('index', ['filters' => ['account' => ['value' => $record->id]]])),
                EditAction::make(),
                DeleteAction::make()->visible(fn (Account $record) => ! $record->system_key && ! $record->lines()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAccounts::route('/'),
        ];
    }
}
