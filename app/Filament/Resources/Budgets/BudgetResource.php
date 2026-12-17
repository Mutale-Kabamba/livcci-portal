<?php

namespace App\Filament\Resources\Budgets;

use App\Filament\Pages\BudgetVsActual;
use App\Filament\Resources\Budgets\Pages\CreateBudget;
use App\Filament\Resources\Budgets\Pages\ListBudgets;
use App\Filament\Resources\Budgets\Pages\ViewBudget;
use App\Filament\Resources\Budgets\RelationManagers\LinesRelationManager;
use App\Models\Budget;
use App\Services\Finance\BudgetService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class BudgetResource extends Resource
{
    protected static ?string $model = Budget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Budgets';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && $record->isDraft();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('year')->numeric()->minValue(2020)->maxValue(2100)->default(now()->year + 1)->required()->live(onBlur: true),
            TextInput::make('name')->default(fn (Get $get) => 'Annual operating budget ' . ($get('year') ?: now()->year + 1))->required()->maxLength(255),
            Select::make('source')->label('Start from')
                ->options(fn () => ['empty' => 'An empty budget']
                    + Budget::orderByDesc('year')->orderByDesc('version')->get()->mapWithKeys(fn ($b) => ['budget:' . $b->id => "Copy of {$b->year} · {$b->label()} · " . (Budget::STATUSES[$b->status] ?? $b->status)])->all()
                    + collect(range(now()->year, now()->year - 3))->mapWithKeys(fn ($y) => ['actuals:' . $y => "Actual income & expenditure of {$y}"])->all())
                ->default('empty')->required()->live(),
            TextInput::make('uplift')->label('Adjust copied amounts by (%)')->numeric()->default(0)
                ->helperText('e.g. 5 for a 5% increase on every line.')
                ->visible(fn (Get $get) => $get('source') !== 'empty'),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('year'),
                TextEntry::make('version')->formatStateUsing(fn ($state) => "v{$state}"),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => Budget::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Budget::STATUS_COLORS[$state] ?? 'gray'),
                TextEntry::make('creator.name')->label('Prepared by')->placeholder('-'),
                TextEntry::make('board')->label('Board approval')->placeholder('-')
                    ->state(fn (Budget $r) => $r->board_approved_on ? $r->board_approved_on->format('d M Y') . ' · ' . $r->board_resolution_ref : null),
                TextEntry::make('agm')->label('AGM approval')->placeholder('-')
                    ->state(fn (Budget $r) => $r->agm_approved_on ? $r->agm_approved_on->format('d M Y') . ' · ' . $r->agm_minute_ref : null),
                TextEntry::make('notes')->placeholder('-')->columnSpan(2),
            ]),
            Section::make('Totals')->columns(5)->columnSpanFull()->schema(function (Budget $record) {
                $t = app(BudgetService::class)->totals($record);

                return [
                    TextEntry::make('t_income')->label('Income')->state($t['income'])->money('ZMW'),
                    TextEntry::make('t_expense')->label('Expenditure')->state($t['expense'])->money('ZMW'),
                    TextEntry::make('t_surplus')->label('Surplus / (deficit)')->state($t['surplus'])->money('ZMW')->color($t['surplus'] < 0 ? 'danger' : 'success'),
                    TextEntry::make('t_dues')->label('Membership (dues) income')->state($t['dues'])->money('ZMW'),
                    TextEntry::make('t_share')->label('Non-dues share of income')
                        ->state($t['non_dues_share'] !== null ? number_format($t['non_dues_share'] * 100, 1) . '%' : '-')
                        ->helperText('Target ' . (BudgetService::NON_DUES_TARGET * 100) . '% by 2030')
                        ->color($t['non_dues_share'] !== null && $t['non_dues_share'] >= BudgetService::NON_DUES_TARGET ? 'success' : 'warning'),
                ];
            }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderByDesc('year')->orderByDesc('version'))
            ->columns([
                TextColumn::make('year')->sortable()->weight('semibold'),
                TextColumn::make('name')->searchable()->description(fn (Budget $r) => "Version {$r->version}"),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Budget::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Budget::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('income')->state(fn (Budget $r) => app(BudgetService::class)->totals($r)['income'])->money('ZMW')->alignEnd(),
                TextColumn::make('expense')->label('Expenditure')->state(fn (Budget $r) => app(BudgetService::class)->totals($r)['expense'])->money('ZMW')->alignEnd(),
                TextColumn::make('non_dues')->label('Non-dues share')->alignEnd()
                    ->state(fn (Budget $r) => app(BudgetService::class)->totals($r)['non_dues_share'])
                    ->formatStateUsing(fn ($state) => $state === null ? '-' : number_format($state * 100, 1) . '%'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Budget::STATUSES),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('vsActual')->label('vs actual')->icon(Heroicon::OutlinedChartBar)->color('gray')
                    ->url(fn (Budget $r) => BudgetVsActual::getUrl(['year' => $r->year, 'budget' => $r->id])),
            ]);
    }

    public static function boardApproveAction(): Action
    {
        return Action::make('boardApprove')
            ->label('Record Board approval')
            ->icon(Heroicon::OutlinedCheck)
            ->color('warning')
            ->visible(fn (Budget $record) => $record->isDraft())
            ->modalDescription('Locks the budget. Any earlier approved version for the year is superseded.')
            ->schema([
                \Filament\Forms\Components\DatePicker::make('on')->label('Board meeting date')->default(now())->required()->native(false),
                TextInput::make('ref')->label('Board resolution / minute reference')->required(),
            ])
            ->action(fn (Budget $record, array $data) => app(BudgetService::class)->approveByBoard($record, $data['on'], $data['ref']));
    }

    public static function agmApproveAction(): Action
    {
        return Action::make('agmApprove')
            ->label('Record AGM approval')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Budget $record) => $record->status === Budget::BOARD_APPROVED)
            ->schema([
                \Filament\Forms\Components\DatePicker::make('on')->label('AGM date')->default(now())->required()->native(false),
                TextInput::make('ref')->label('AGM minute reference')->required(),
            ])
            ->action(fn (Budget $record, array $data) => app(BudgetService::class)->approveByAgm($record, $data['on'], $data['ref']));
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBudgets::route('/'),
            'create' => CreateBudget::route('/create'),
            'view' => ViewBudget::route('/{record}'),
        ];
    }
}
