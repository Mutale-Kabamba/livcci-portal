<?php

namespace App\Filament\Resources\SalesInvoices;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Filament\Resources\SalesInvoices\Pages\CreateSalesInvoice;
use App\Filament\Resources\SalesInvoices\Pages\EditSalesInvoice;
use App\Filament\Resources\SalesInvoices\Pages\ListSalesInvoices;
use App\Filament\Resources\SalesInvoices\Pages\ViewSalesInvoice;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\ChamberEvent;
use App\Models\CostCentre;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SalesReceipt;
use App\Models\Service;
use App\Services\Finance\SalesInvoiceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class SalesInvoiceResource extends Resource
{
    protected static ?string $model = SalesInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Sales invoices';

    protected static ?string $recordTitleAttribute = 'number';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record->isDraft();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $total = fn (Get $get) => collect($get('lines') ?? [])->sum(fn ($l) => (float) ($l['quantity'] ?? 0) * (float) ($l['unit_price'] ?? 0));

        return $schema->columns(1)->components([
            Section::make('Invoice')->columns(3)->schema([
                Select::make('customer_id')->label('Customer')
                    ->options(fn () => Customer::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->required()->live()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('email')->email(),
                        TextInput::make('phone'),
                    ])
                    ->createOptionUsing(fn (array $data) => Customer::create($data + ['is_active' => true])->id),
                DatePicker::make('issue_date')->label('Invoice date')->default(now())->required()->native(false),
                DatePicker::make('due_date')->label('Due')->default(now()->addDays(30))->required()->native(false),
                Select::make('chamber_event_id')->label('For an event (optional)')
                    ->options(fn () => ChamberEvent::events()->orderByDesc('event_date')->limit(100)->pluck('title', 'id'))
                    ->searchable()
                    ->helperText('e.g. EXPO sponsorship or exhibition stands: the income goes to that event\'s P&L.'),
                Textarea::make('notes')->label('Notes on the invoice')->rows(2)->columnSpan(2),
            ]),
            Section::make('Lines')->schema([
                Repeater::make('lines')->hiddenLabel()->live()->minItems(1)->defaultItems(1)->addActionLabel('Add line')->columns(12)
                    ->schema([
                        Select::make('service_id')->label('Service')
                            ->options(fn () => Service::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()->live()->columnSpan(3)
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                if ($service = Service::find($state)) {
                                    $set('description', $service->name);
                                    $set('unit_price', $service->priceFor(Customer::find($get('../../customer_id'))));
                                    $set('account_id', $service->account_id);
                                    $set('cost_centre_id', $service->cost_centre_id);
                                }
                            }),
                        TextInput::make('description')->required()->columnSpan(3),
                        TextInput::make('quantity')->label('Qty')->numeric()->default(1)->minValue(0.01)->required()->live(onBlur: true)->columnSpan(1),
                        TextInput::make('unit_price')->label('Price')->numeric()->minValue(0.01)->required()->live(onBlur: true)->columnSpan(1),
                        Select::make('account_id')->label('Income account')
                            ->options(fn () => collect(Account::options())->only([Account::TYPES['income']])->all())
                            ->searchable()->required()->columnSpan(2),
                        Select::make('cost_centre_id')->label('Cost centre')
                            ->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->code]))
                            ->columnSpan(2),
                    ]),
                Text::make(fn (Get $get) => 'Total ZMW ' . number_format($total($get), 2))->weight('bold'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextEntry::make('number'),
                TextEntry::make('customer.name')->label('Customer'),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => SalesInvoice::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => SalesInvoice::STATUS_COLORS[$state] ?? 'gray'),
                TextEntry::make('event.title')->label('Event')->placeholder('-'),
                TextEntry::make('issue_date')->date('d M Y'),
                TextEntry::make('due_date')->date('d M Y')->color(fn (SalesInvoice $r) => $r->isOverdue() ? 'danger' : null),
                TextEntry::make('total')->money('ZMW')->weight('bold'),
                TextEntry::make('balance')->label('Still owed')->state(fn (SalesInvoice $r) => $r->balance())->money('ZMW'),
                TextEntry::make('journalEntry.number')->label('Journal')->placeholder('-')
                    ->url(fn (SalesInvoice $r) => $r->journal_entry_id ? JournalEntryResource::getUrl('view', ['record' => $r->journal_entry_id]) : null),
                TextEntry::make('notes')->placeholder('-')->columnSpan(2),
                TextEntry::make('void_reason')->label('Void reason')->visible(fn (SalesInvoice $r) => filled($r->void_reason)),
            ]),
            Section::make('Lines')->schema([
                RepeatableEntry::make('lines')->hiddenLabel()->table([
                    RepeatableEntry\TableColumn::make('Description'),
                    RepeatableEntry\TableColumn::make('Qty')->alignEnd(),
                    RepeatableEntry\TableColumn::make('Price')->alignEnd(),
                    RepeatableEntry\TableColumn::make('Amount')->alignEnd(),
                    RepeatableEntry\TableColumn::make('Account'),
                    RepeatableEntry\TableColumn::make('Cost centre'),
                ])->schema([
                    TextEntry::make('description'),
                    TextEntry::make('quantity')->numeric(2),
                    TextEntry::make('unit_price')->numeric(2),
                    TextEntry::make('amount')->numeric(2),
                    TextEntry::make('account.code'),
                    TextEntry::make('costCentre.code')->placeholder('-'),
                ]),
            ]),
            Section::make('Receipts')->visible(fn (SalesInvoice $r) => $r->receipts()->exists())->schema([
                RepeatableEntry::make('receipts')->hiddenLabel()->table([
                    RepeatableEntry\TableColumn::make('Receipt'),
                    RepeatableEntry\TableColumn::make('Date'),
                    RepeatableEntry\TableColumn::make('Method'),
                    RepeatableEntry\TableColumn::make('Reference'),
                    RepeatableEntry\TableColumn::make('Amount')->alignEnd(),
                ])->schema([
                    TextEntry::make('number'),
                    TextEntry::make('received_on')->date('d M Y'),
                    TextEntry::make('method')->formatStateUsing(fn ($state) => SalesReceipt::METHODS[$state] ?? $state),
                    TextEntry::make('reference')->placeholder('-'),
                    TextEntry::make('amount')->numeric(2),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('customer'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('issue_date')->label('Date')->date('d M Y')->sortable(),
                TextColumn::make('customer.name')->label('Customer')->searchable()->wrap(),
                TextColumn::make('total')->money('ZMW')->alignEnd(),
                TextColumn::make('owed')->label('Owed')->alignEnd()->money('ZMW')->state(fn (SalesInvoice $r) => in_array($r->status, [SalesInvoice::ISSUED, SalesInvoice::PART_PAID], true) ? $r->balance() : null)
                    ->placeholder('-')->color(fn (SalesInvoice $r) => $r->isOverdue() ? 'danger' : null)
                    ->description(fn (SalesInvoice $r) => $r->isOverdue() ? 'Overdue since ' . $r->due_date->format('d M') : null),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => SalesInvoice::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => SalesInvoice::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(SalesInvoice::STATUSES),
                SelectFilter::make('customer_id')->label('Customer')->relationship('customer', 'name')->searchable(),
                SelectFilter::make('chamber_event_id')->label('Event')->relationship('event', 'title')->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                static::issueAction(),
                static::receiveAction(),
            ]);
    }

    private static function attempt(callable $fn, string $success): void
    {
        try {
            $fn();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
        }
    }

    public static function issueAction(): Action
    {
        return Action::make('issue')->icon(Heroicon::OutlinedPaperAirplane)->color('warning')
            ->visible(fn (SalesInvoice $record) => $record->isDraft())
            ->requiresConfirmation()
            ->modalDescription('Issuing posts the income to the books. After that the invoice can only be voided.')
            ->action(fn (SalesInvoice $record) => static::attempt(fn () => app(SalesInvoiceService::class)->issue($record, auth()->user()), "{$record->number} issued"));
    }

    public static function receiveAction(): Action
    {
        return Action::make('receive')->label('Record payment')->icon(Heroicon::OutlinedBanknotes)->color('success')
            ->visible(fn (SalesInvoice $record) => in_array($record->status, [SalesInvoice::ISSUED, SalesInvoice::PART_PAID], true))
            ->fillForm(fn (SalesInvoice $record) => ['amount' => $record->balance(), 'received_on' => now()->toDateString(),
                'bank_account_id' => BankAccount::where('is_active', true)->where('kind', 'bank')->value('id'), 'method' => 'bank_transfer'])
            ->schema([
                TextInput::make('amount')->numeric()->minValue(0.01)->required(),
                DatePicker::make('received_on')->required()->native(false),
                Select::make('method')->options(SalesReceipt::METHODS)->required(),
                Select::make('bank_account_id')->label('Into')->options(fn () => BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($b) => [$b->id => $b->label()]))->required(),
                TextInput::make('reference')->label('Reference / cheque no.'),
            ])
            ->action(fn (SalesInvoice $record, array $data) => static::attempt(fn () => app(SalesInvoiceService::class)->receive($record, $data, auth()->user()), 'Payment recorded'));
    }

    public static function voidAction(): Action
    {
        return Action::make('void')->label('Void invoice')->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (SalesInvoice $record) => in_array($record->status, [SalesInvoice::DRAFT, SalesInvoice::ISSUED], true))
            ->schema([Textarea::make('reason')->required()])
            ->action(fn (SalesInvoice $record, array $data) => static::attempt(fn () => app(SalesInvoiceService::class)->void($record, $data['reason'], auth()->user()), "{$record->number} voided"));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSalesInvoices::route('/'),
            'create' => CreateSalesInvoice::route('/create'),
            'view' => ViewSalesInvoice::route('/{record}'),
            'edit' => EditSalesInvoice::route('/{record}/edit'),
        ];
    }
}
