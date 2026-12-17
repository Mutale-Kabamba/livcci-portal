<?php

namespace App\Filament\Resources\JournalEntries;

use App\Filament\Resources\JournalEntries\Pages\CreateJournalEntry;
use App\Filament\Resources\JournalEntries\Pages\EditJournalEntry;
use App\Filament\Resources\JournalEntries\Pages\ListJournalEntries;
use App\Filament\Resources\JournalEntries\Pages\ViewJournalEntry;
use App\Models\Account;
use App\Models\BusinessProfile;
use App\Models\CostCentre;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Services\Finance\LedgerService;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class JournalEntryResource extends Resource
{
    protected static ?string $model = JournalEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Journal entries';

    protected static ?string $modelLabel = 'journal entry';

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
        return static::canViewAny() && $record->isDraft();
    }

    public static function form(Schema $schema): Schema
    {
        $total = fn (Get $get, string $side): float => round(collect($get('lines') ?? [])->sum(fn ($l) => (float) ($l[$side] ?? 0)), 2);

        return $schema->columns(1)->components([
            Section::make('Voucher')
                ->description('Entries are saved as drafts. Posting puts them in the books: after that they can only be reversed.')
                ->columns(4)
                ->schema([
                    DatePicker::make('entry_date')->label('Date')->required()->default(now())->native(false),
                    Select::make('type')->options(collect(JournalEntry::TYPES)->only(JournalEntry::MANUAL_TYPES))->default('manual')->required(),
                    TextInput::make('reference')->placeholder('Receipt, cheque or invoice no.'),
                    TextInput::make('description')->required()->maxLength(255)->columnSpanFull(),
                ]),

            Section::make('Lines')
                ->schema([
                    Repeater::make('lines')
                        ->hiddenLabel()
                        ->live()
                        ->minItems(2)
                        ->defaultItems(2)
                        ->addActionLabel('Add line')
                        ->columns(12)
                        ->schema([
                            Select::make('account_id')->label('Account')->options(fn () => Account::options())->searchable()->required()->columnSpan(3),
                            Select::make('cost_centre_id')->label('Cost centre')
                                ->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                                ->searchable()->columnSpan(2),
                            Select::make('business_profile_id')->label('Member')
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search) => BusinessProfile::where('company_name', 'like', "%{$search}%")->limit(20)->pluck('company_name', 'id'))
                                ->getOptionLabelUsing(fn ($value) => BusinessProfile::withTrashed()->find($value)?->company_name)
                                ->columnSpan(2),
                            TextInput::make('description')->label('Narration')->columnSpan(2),
                            TextInput::make('debit')->numeric()->minValue(0)->live(onBlur: true)->columnSpan(1)->extraInputAttributes(['class' => 'text-right']),
                            TextInput::make('credit')->numeric()->minValue(0)->live(onBlur: true)->columnSpan(1)->extraInputAttributes(['class' => 'text-right']),
                        ]),
                    Text::make(function (Get $get) use ($total) {
                        $dr = $total($get, 'debit');
                        $cr = $total($get, 'credit');
                        $diff = round($dr - $cr, 2);

                        return sprintf('Debits ZMW %s · Credits ZMW %s · %s', number_format($dr, 2), number_format($cr, 2),
                            $diff == 0.0 ? 'Balanced' : 'Out of balance by ZMW ' . number_format(abs($diff), 2));
                    })->color(fn (Get $get) => round($total($get, 'debit') - $total($get, 'credit'), 2) == 0.0 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()
                ->columns(4)
                ->schema([
                    TextEntry::make('number')->placeholder('Draft (numbered on posting)'),
                    TextEntry::make('entry_date')->date('d M Y'),
                    TextEntry::make('type')->badge()->formatStateUsing(fn ($state) => JournalEntry::TYPES[$state] ?? $state),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => JournalEntry::STATUSES[$state] ?? $state)
                        ->color(fn ($state) => JournalEntry::STATUS_COLORS[$state] ?? 'gray'),
                    TextEntry::make('description')->columnSpan(2),
                    TextEntry::make('reference')->placeholder('-'),
                    TextEntry::make('source')->label('Created from')->state(fn (JournalEntry $record) => $record->sourceLabel())->placeholder('Entered by hand'),
                    TextEntry::make('creator.name')->label('Prepared by')->placeholder('System'),
                    TextEntry::make('poster.name')->label('Posted by')->placeholder(fn (JournalEntry $record) => $record->posted_at ? 'System' : '-'),
                    TextEntry::make('posted_at')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('reversal')->label('Reversal')
                        ->state(fn (JournalEntry $record) => $record->reversedBy ? 'Reversed by ' . $record->reversedBy->number : ($record->reversalOf ? 'Reverses ' . $record->reversalOf->number : null))
                        ->placeholder('-'),
                ]),
            Section::make('Lines')->schema([
                RepeatableEntry::make('lines')
                    ->hiddenLabel()
                    ->table([
                        RepeatableEntry\TableColumn::make('Account'),
                        RepeatableEntry\TableColumn::make('Cost centre'),
                        RepeatableEntry\TableColumn::make('Member'),
                        RepeatableEntry\TableColumn::make('Narration'),
                        RepeatableEntry\TableColumn::make('Debit')->alignEnd(),
                        RepeatableEntry\TableColumn::make('Credit')->alignEnd(),
                    ])
                    ->schema([
                        TextEntry::make('account.name')->state(fn ($record) => $record->account?->label()),
                        TextEntry::make('costCentre.code')->placeholder('-'),
                        TextEntry::make('businessProfile.company_name')->placeholder('-'),
                        TextEntry::make('description')->placeholder('-'),
                        TextEntry::make('debit')->numeric(2)->formatStateUsing(fn ($state) => (float) $state ? number_format((float) $state, 2) : ''),
                        TextEntry::make('credit')->numeric(2)->formatStateUsing(fn ($state) => (float) $state ? number_format((float) $state, 2) : ''),
                    ]),
                Text::make(fn (JournalEntry $record) => sprintf('Totals: debit ZMW %s · credit ZMW %s', number_format($record->totalDebit(), 2), number_format($record->totalCredit(), 2))),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['source', 'financialYear'])->withSum('lines', 'debit'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('entry_date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('number')->placeholder('Draft')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('entry_date')->label('Date')->date('d M Y')->sortable(),
                TextColumn::make('description')->searchable()->wrap()->limit(80)
                    ->description(fn (JournalEntry $record) => $record->sourceLabel()),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => JournalEntry::TYPES[$state] ?? $state)->color('gray'),
                TextColumn::make('lines_sum_debit')->label('Amount')->money('ZMW')->alignEnd(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => JournalEntry::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => JournalEntry::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('financial_year_id')->label('Financial year')
                    ->options(fn () => FinancialYear::orderByDesc('year')->pluck('year', 'id')->map(fn ($y) => "FY $y")),
                SelectFilter::make('status')->options(JournalEntry::STATUSES),
                SelectFilter::make('type')->options(JournalEntry::TYPES),
                SelectFilter::make('account')->label('Account')
                    ->options(fn () => Account::options(false))
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('lines', fn ($l) => $l->where('account_id', $id)))),
                SelectFilter::make('cost_centre')->label('Cost centre')
                    ->options(fn () => CostCentre::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('lines', fn ($l) => $l->where('cost_centre_id', $id)))),
            ])
            ->recordActions([
                ViewAction::make(),
                static::postAction(),
            ]);
    }

    public static function postAction(): Action
    {
        return Action::make('post')
            ->label('Post')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (JournalEntry $record) => $record->isDraft() && static::canViewAny())
            ->requiresConfirmation()
            ->modalDescription('Once posted, the entry is part of the books and can only be cancelled by reversing it.')
            ->action(function (JournalEntry $record) {
                try {
                    $posted = app(LedgerService::class)->postDraft($record, auth()->user());
                    Notification::make()->success()->title("Posted as {$posted->number}")->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Not posted')->body(collect($e->errors())->flatten()->implode(' '))->send();
                }
            });
    }

    public static function reverseAction(): Action
    {
        return Action::make('reverse')
            ->label('Reverse')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (JournalEntry $record) => $record->isPosted() && static::canViewAny())
            ->modalDescription('Posts a mirror-image entry that cancels this one. Both stay in the books.')
            ->schema([
                DatePicker::make('date')->label('Reversal date')->default(now())->required()->native(false),
                Textarea::make('reason')->required()->maxLength(200),
            ])
            ->action(function (JournalEntry $record, array $data) {
                try {
                    $reversal = app(LedgerService::class)->reverse($record, $data['reason'], $data['date'], auth()->user());
                    Notification::make()->success()->title("Reversed by {$reversal->number}")->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Not reversed')->body(collect($e->errors())->flatten()->implode(' '))->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalEntries::route('/'),
            'create' => CreateJournalEntry::route('/create'),
            'view' => ViewJournalEntry::route('/{record}'),
            'edit' => EditJournalEntry::route('/{record}/edit'),
        ];
    }
}
