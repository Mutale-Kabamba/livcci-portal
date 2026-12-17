<?php

namespace App\Filament\Resources\BankAccounts;

use App\Filament\Resources\BankAccounts\Pages\ManageBankAccounts;
use App\Filament\Resources\BankAccounts\Pages\ReconcileBankAccount;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Services\Finance\BankReconciliationService;
use App\Services\Finance\LedgerService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class BankAccountResource extends Resource
{
    protected static ?string $model = BankAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 22;

    protected static ?string $navigationLabel = 'Bank & reconciliation';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('kind')->options(BankAccount::KINDS)->default('bank')->required(),
            Select::make('account_id')->label('Ledger account')
                ->options(fn (?BankAccount $record) => Account::where('type', 'asset')->whereIn('subtype', ['bank', 'cash'])
                    ->whereNotIn('id', BankAccount::when($record, fn ($q) => $q->whereKeyNot($record->id))->pluck('account_id'))
                    ->orderBy('code')->get()->mapWithKeys(fn ($a) => [$a->id => $a->label()]))
                ->required()
                ->helperText('Add a new bank account to the chart of accounts first (type Asset, subtype bank).'),
            TextInput::make('bank_name'),
            TextInput::make('account_number'),
            TextInput::make('branch'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->weight('semibold')->description(fn (BankAccount $r) => trim($r->bank_name . ' ' . $r->account_number) ?: null),
                TextColumn::make('kind')->badge()->formatStateUsing(fn ($state) => BankAccount::KINDS[$state] ?? $state)->color('gray'),
                TextColumn::make('account.code')->label('Ledger'),
                TextColumn::make('book_balance')->label('Book balance')->alignEnd()->money('ZMW')
                    ->state(fn (BankAccount $r) => app(LedgerService::class)->balance($r->account)),
                TextColumn::make('to_match')->label('Statement lines to match')->alignEnd()
                    ->state(fn (BankAccount $r) => $r->statementLines()->where('status', BankStatementLine::UNMATCHED)->count())
                    ->color(fn ($state) => $state ? 'warning' : null),
                TextColumn::make('last_reconciled')->label('Last reconciled')
                    ->state(fn (BankAccount $r) => $r->reconciliations()->latest('statement_date')->value('statement_date'))
                    ->date('d M Y')->placeholder('Never'),
                IconColumn::make('is_active')->label('Active')->boolean()->alignCenter(),
            ])
            ->recordActions([
                Action::make('reconcile')->icon(Heroicon::OutlinedCheckBadge)->color('primary')
                    ->url(fn (BankAccount $r) => static::getUrl('reconcile', ['record' => $r])),
                static::importAction(),
                EditAction::make(),
            ]);
    }

    public static function importAction(): Action
    {
        return Action::make('import')
            ->label('Import statement')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->modalDescription('A CSV export from internet banking or Lenco. The first row must be headings: Date, Description, Reference, and either Amount or Debit/Credit (money out / money in). Balance is optional. Lines already imported are skipped.')
            ->schema([
                FileUpload::make('file')->label('Statement (CSV)')->disk('local')->directory('bank-statements')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/csv'])
                    ->maxSize(5120)->required(),
            ])
            ->action(function (BankAccount $record, array $data) {
                try {
                    $result = app(BankReconciliationService::class)->importCsv($record, Storage::disk('local')->path($data['file']));
                    Notification::make()->success()->title("Imported {$result['imported']} lines")
                        ->body($result['skipped'] ? "{$result['skipped']} were already imported or had no amount." : null)->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Statement not imported')->body(collect($e->errors())->flatten()->implode(' '))->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBankAccounts::route('/'),
            'reconcile' => ReconcileBankAccount::route('/{record}/reconcile'),
        ];
    }
}
