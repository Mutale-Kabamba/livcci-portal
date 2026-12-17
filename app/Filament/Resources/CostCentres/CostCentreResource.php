<?php

namespace App\Filament\Resources\CostCentres;

use App\Filament\Resources\CostCentres\Pages\ManageCostCentres;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\CostCentre;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class CostCentreResource extends Resource
{
    protected static ?string $model = CostCentre::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 13;

    protected static ?string $navigationLabel = 'Cost centres';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->required()->maxLength(30)->unique(ignoreRecord: true),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('kind')->options(CostCentre::KINDS)->default('general')->required(),
            Toggle::make('is_active')->default(true)->inline(false),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        // Income less expenditure per cost centre, from posted entries.
        $net = fn (string $type) => DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereColumn('journal_lines.cost_centre_id', 'cost_centres.id')
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->where('accounts.type', $type)
            ->selectRaw($type === 'income' ? 'COALESCE(SUM(credit - debit), 0)' : 'COALESCE(SUM(debit - credit), 0)');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->select('cost_centres.*')
                ->selectSub($net('income'), 'income_total')
                ->selectSub($net('expense'), 'expense_total'))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->sortable()->searchable()->weight('semibold'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('kind')->badge()->formatStateUsing(fn ($state) => CostCentre::KINDS[$state] ?? $state)->color('gray'),
                TextColumn::make('income_total')->label('Income')->money('ZMW')->alignEnd(),
                TextColumn::make('expense_total')->label('Expenditure')->money('ZMW')->alignEnd(),
                TextColumn::make('surplus')->label('Surplus')->alignEnd()
                    ->state(fn ($record) => (float) $record->income_total - (float) $record->expense_total)
                    ->money('ZMW')
                    ->color(fn ($state) => $state < 0 ? 'danger' : null),
                IconColumn::make('is_active')->label('Active')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('kind')->options(CostCentre::KINDS),
            ])
            ->recordActions([
                Action::make('entries')->label('Entries')->icon(Heroicon::OutlinedBookOpen)->color('gray')
                    ->url(fn (CostCentre $record) => JournalEntryResource::getUrl('index', ['filters' => ['cost_centre' => ['value' => $record->id]]])),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCostCentres::route('/'),
        ];
    }
}
