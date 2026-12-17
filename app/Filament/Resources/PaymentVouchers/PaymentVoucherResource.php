<?php

namespace App\Filament\Resources\PaymentVouchers;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Filament\Resources\PaymentVouchers\Pages\CreatePaymentVoucher;
use App\Filament\Resources\PaymentVouchers\Pages\EditPaymentVoucher;
use App\Filament\Resources\PaymentVouchers\Pages\ListPaymentVouchers;
use App\Filament\Resources\PaymentVouchers\Pages\ViewPaymentVoucher;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BoardMember;
use App\Models\CostCentre;
use App\Models\Payee;
use App\Models\PaymentVoucher;
use App\Services\Finance\PaymentVoucherService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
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

class PaymentVoucherResource extends Resource
{
    protected static ?string $model = PaymentVoucher::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Payment vouchers';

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

    public static function getNavigationBadge(): ?string
    {
        $n = PaymentVoucher::where('status', PaymentVoucher::APPROVED)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Approved, waiting to be paid';
    }

    public static function form(Schema $schema): Schema
    {
        $costCentres = fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]);

        return $schema->columns(1)->components([
            Section::make('Voucher')->columns(3)->schema([
                DatePicker::make('voucher_date')->label('Date')->default(now())->required()->native(false),
                Select::make('payee_id')->label('Pay to')
                    ->options(fn () => Payee::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->required()->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                        $default = Payee::find($state)?->default_account_id;
                        if ($default) {
                            $set('lines', collect($get('lines') ?? [])->map(fn ($l) => $l + ['account_id' => null])
                                ->map(fn ($l) => $l['account_id'] ? $l : array_merge($l, ['account_id' => $default]))->all());
                        }
                    })
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        Select::make('kind')->options(Payee::KINDS)->default('supplier')->required(),
                        TextInput::make('phone'),
                    ])
                    ->createOptionUsing(fn (array $data) => Payee::create($data + ['is_active' => true])->id),
                Select::make('bank_account_id')->label('Pay from')
                    ->options(fn () => BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($b) => [$b->id => $b->label()]))
                    ->default(fn () => BankAccount::where('is_active', true)->where('kind', 'bank')->value('id'))
                    ->required(),
                TextInput::make('description')->label('What is it for?')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('payee_invoice_ref')->label("Payee's invoice / quotation no."),
                FileUpload::make('supporting_document_path')->label('Supporting document (invoice, quotation, claim)')
                    ->disk('local')->directory('voucher-documents')->maxSize(10240)
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->columnSpan(2),
                TextInput::make('board_resolution_ref')->label('Board resolution ref.')
                    ->helperText(fn () => 'Needed above ZMW ' . number_format(PaymentVoucherService::approvalLimit(), 2) . '.'),
            ]),
            Section::make('Charge to')->schema([
                Repeater::make('lines')
                    ->hiddenLabel()
                    ->live()
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel('Add line')
                    ->columns(12)
                    ->schema([
                        Select::make('account_id')->label('Account')->options(fn () => Account::options())->searchable()->required()->columnSpan(4),
                        Select::make('cost_centre_id')->label('Cost centre')->options($costCentres)->searchable()->columnSpan(3),
                        TextInput::make('description')->label('Detail')->columnSpan(3),
                        TextInput::make('amount')->numeric()->minValue(0.01)->required()->live(onBlur: true)->columnSpan(2),
                    ]),
                Text::make(fn (Get $get) => 'Total ZMW ' . number_format(collect($get('lines') ?? [])->sum(fn ($l) => (float) ($l['amount'] ?? 0)), 2))->weight('bold'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextEntry::make('number'),
                TextEntry::make('voucher_date')->date('d M Y'),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => PaymentVoucher::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => PaymentVoucher::STATUS_COLORS[$state] ?? 'gray'),
                TextEntry::make('amount')->money('ZMW')->weight('bold'),
                TextEntry::make('payee.name')->label('Pay to'),
                TextEntry::make('bankAccount.name')->label('Pay from'),
                TextEntry::make('description')->columnSpan(2),
                TextEntry::make('payee_invoice_ref')->label("Payee's invoice")->placeholder('-'),
                TextEntry::make('board_resolution_ref')->label('Board resolution')->placeholder('-'),
                TextEntry::make('preparer.name')->label('Prepared by')->placeholder('-'),
                TextEntry::make('approver.name')->label('Approved by')->placeholder('-')
                    ->helperText(fn (PaymentVoucher $r) => $r->approved_at?->format('d M Y H:i')),
                TextEntry::make('status_reason')->label('Reason')->visible(fn (PaymentVoucher $r) => filled($r->status_reason))->columnSpanFull(),
            ]),
            Section::make('Payment')->columns(4)->visible(fn (PaymentVoucher $r) => in_array($r->status, [PaymentVoucher::PAID, PaymentVoucher::VOID], true))->schema([
                TextEntry::make('payment_method')->formatStateUsing(fn ($state) => PaymentVoucher::METHODS[$state] ?? $state),
                TextEntry::make('payment_reference')->label('Cheque / transaction no.')->placeholder('-'),
                TextEntry::make('paid_on')->date('d M Y'),
                TextEntry::make('journalEntry.number')->label('Journal')
                    ->url(fn (PaymentVoucher $r) => $r->journal_entry_id ? JournalEntryResource::getUrl('view', ['record' => $r->journal_entry_id]) : null),
                TextEntry::make('signatoryOne.name')->label('Signatory 1')->helperText(fn (PaymentVoucher $r) => $r->signatoryOne?->position_label),
                TextEntry::make('signatoryTwo.name')->label('Signatory 2')->helperText(fn (PaymentVoucher $r) => $r->signatoryTwo?->position_label),
                TextEntry::make('releaser.name')->label('Released by')->helperText(fn (PaymentVoucher $r) => $r->released_at?->format('d M Y H:i')),
            ]),
            Section::make('Charged to')->schema([
                RepeatableEntry::make('lines')->hiddenLabel()
                    ->table([
                        RepeatableEntry\TableColumn::make('Account'),
                        RepeatableEntry\TableColumn::make('Cost centre'),
                        RepeatableEntry\TableColumn::make('Detail'),
                        RepeatableEntry\TableColumn::make('Amount')->alignEnd(),
                    ])
                    ->schema([
                        TextEntry::make('account.name')->state(fn ($record) => $record->account?->label()),
                        TextEntry::make('costCentre.code')->placeholder('-'),
                        TextEntry::make('description')->placeholder('-'),
                        TextEntry::make('amount')->numeric(2),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['payee', 'bankAccount']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('voucher_date')->label('Date')->date('d M Y')->sortable(),
                TextColumn::make('payee.name')->label('Payee')->searchable()->description(fn (PaymentVoucher $r) => $r->description)->wrap(),
                TextColumn::make('amount')->money('ZMW')->alignEnd()->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => PaymentVoucher::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => PaymentVoucher::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('payment_reference')->label('Cheque / ref.')->placeholder('-')
                    ->description(fn (PaymentVoucher $r) => $r->paid_on?->format('d M Y'))->toggleable(),
                TextColumn::make('signatories')->label('Signed by')->toggleable()
                    ->state(fn (PaymentVoucher $r) => collect([$r->signatoryOne?->name, $r->signatoryTwo?->name])->filter()->implode(' & ') ?: null)
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')->options(PaymentVoucher::STATUSES),
                SelectFilter::make('payee_id')->label('Payee')->relationship('payee', 'name')->searchable(),
                SelectFilter::make('bank_account_id')->label('Paid from')->relationship('bankAccount', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                static::approveAction(),
                static::releaseAction(),
            ]);
    }

    // ── Workflow actions (used on the list and the view page) ────────

    private static function attempt(callable $fn, string $success): void
    {
        try {
            $fn();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
        }
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->icon(Heroicon::OutlinedCheck)
            ->color('warning')
            ->visible(fn (PaymentVoucher $record) => $record->isDraft())
            ->modalDescription(fn (PaymentVoucher $record) => "Approve payment of ZMW " . number_format((float) $record->amount, 2) . " to {$record->payee->name}?")
            ->schema(fn (PaymentVoucher $record) => (float) $record->amount > PaymentVoucherService::approvalLimit() ? [
                TextInput::make('board_resolution_ref')->label('Board resolution reference')->required()
                    ->default($record->board_resolution_ref)
                    ->helperText('Above ZMW ' . number_format(PaymentVoucherService::approvalLimit(), 2) . ' the Board must have approved this payment.'),
            ] : [])
            ->action(fn (PaymentVoucher $record, array $data) => static::attempt(
                fn () => app(PaymentVoucherService::class)->approve($record, auth()->user(), $data['board_resolution_ref'] ?? null),
                "{$record->number} approved"
            ));
    }

    public static function releaseAction(): Action
    {
        $signatories = fn () => BoardMember::where('is_active', true)->where('is_bank_signatory', true)->orderBy('sort')->get()
            ->mapWithKeys(fn ($m) => [$m->id => $m->name . ' (' . $m->position_label . ')']);

        return Action::make('release')
            ->label('Pay')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (PaymentVoucher $record) => $record->status === PaymentVoucher::APPROVED)
            ->modalHeading(fn (PaymentVoucher $record) => "Pay {$record->number}")
            ->modalDescription(fn (PaymentVoucher $record) => 'ZMW ' . number_format((float) $record->amount, 2) . " to {$record->payee->name} from {$record->bankAccount->name}. This posts the payment to the books.")
            ->schema([
                Select::make('payment_method')->options(PaymentVoucher::METHODS)->default('eft')->required()->live(),
                TextInput::make('payment_reference')->label('Cheque / transaction no.')
                    ->required(fn (Get $get) => $get('payment_method') !== 'cash'),
                DatePicker::make('paid_on')->label('Paid on')->default(now())->required()->native(false),
                Select::make('signatory_one_id')->label('First signatory')->options($signatories)->required(),
                Select::make('signatory_two_id')->label('Second signatory')->options($signatories)->required()->different('signatory_one_id')
                    ->helperText('Two different authorised signatories (Constitution). Manage them under Payment vouchers › Signatories & limits.'),
            ])
            ->action(fn (PaymentVoucher $record, array $data) => static::attempt(
                fn () => app(PaymentVoucherService::class)->release($record, $data, auth()->user()),
                "{$record->number} paid and posted"
            ));
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancel voucher')
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (PaymentVoucher $record) => in_array($record->status, [PaymentVoucher::DRAFT, PaymentVoucher::APPROVED], true))
            ->schema([Textarea::make('reason')->required()])
            ->action(fn (PaymentVoucher $record, array $data) => static::attempt(
                fn () => app(PaymentVoucherService::class)->cancel($record, $data['reason']),
                "{$record->number} cancelled"
            ));
    }

    public static function voidAction(): Action
    {
        return Action::make('void')
            ->label('Void payment')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (PaymentVoucher $record) => $record->status === PaymentVoucher::PAID)
            ->modalDescription('For a stopped cheque or a failed transfer: the payment is reversed in the books.')
            ->schema([
                DatePicker::make('date')->label('Reversal date')->default(now())->required()->native(false),
                Textarea::make('reason')->required(),
            ])
            ->action(fn (PaymentVoucher $record, array $data) => static::attempt(
                fn () => app(PaymentVoucherService::class)->void($record, $data['reason'], $data['date'], auth()->user()),
                "{$record->number} voided"
            ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentVouchers::route('/'),
            'create' => CreatePaymentVoucher::route('/create'),
            'view' => ViewPaymentVoucher::route('/{record}'),
            'edit' => EditPaymentVoucher::route('/{record}/edit'),
        ];
    }
}
