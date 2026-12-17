<?php

namespace App\Filament\Resources\Budgets\RelationManagers;

use App\Models\Account;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\CostCentre;
use App\Services\Finance\BudgetService;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Budget lines';

    public function isReadOnly(): bool
    {
        return ! $this->getOwnerRecord()->isDraft();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('account_id')->label('Account')
                ->options(fn () => collect(Account::options())->only([Account::TYPES['income'], Account::TYPES['expense']])->all())
                ->searchable()->required(),
            Select::make('cost_centre_id')->label('Cost centre')
                ->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                ->searchable(),
            Select::make('strategic_pillar_id')->label('Strategic pillar')->options(fn () => BudgetService::pillarOptions()),
            TextInput::make('description')->maxLength(255),
            TextInput::make('amount')->label('Annual amount (ZMW)')->numeric()->minValue(0)->required()
                ->disabled(fn (Get $get) => ! $get('even'))->dehydrated(),
            Toggle::make('even')->label('Spread evenly over 12 months')->default(true)->live()->inline(false)
                ->afterStateHydrated(function (Toggle $component, ?BudgetLine $record) {
                    if ($record) {
                        $even = BudgetLine::normaliseMonthly(null, (float) $record->amount);
                        $component->state($even == array_map('floatval', $record->monthly ?? []));
                    }
                }),
            Grid::make(6)->columnSpanFull()->visible(fn (Get $get) => ! $get('even'))->schema(
                collect(BudgetLine::MONTHS)->map(fn ($m, $i) => TextInput::make("monthly.$i")->label($m)->numeric()->default(0))->all()
            ),
        ]);
    }

    /** Even spread: drop the months so the model spreads the annual amount. */
    private static function prepare(array $data): array
    {
        if ($data['even'] ?? true) {
            $data['monthly'] = null;
        }
        unset($data['even']);

        return $data;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['account', 'costCentre', 'pillar'])
                ->join('accounts', 'accounts.id', '=', 'budget_lines.account_id')
                ->select('budget_lines.*')
                ->orderByRaw("CASE accounts.type WHEN 'income' THEN 1 ELSE 2 END")->orderBy('accounts.code'))
            ->defaultGroup(Group::make('account.type')->label('')->getTitleFromRecordUsing(fn (BudgetLine $r) => Account::TYPES[$r->account->type] ?? $r->account->type))
            ->paginated([50, 100, 'all'])
            ->defaultPaginationPageOption(100)
            ->columns([
                TextColumn::make('account.name')->label('Account')->state(fn (BudgetLine $r) => $r->account?->label())->searchable(['accounts.name', 'accounts.code']),
                TextColumn::make('costCentre.code')->label('Cost centre')->placeholder('-'),
                TextColumn::make('pillar.title')->label('Pillar')->placeholder('-')->limit(30)->toggleable(),
                TextColumn::make('description')->placeholder('-')->toggleable(),
                TextColumn::make('q1')->label('Q1')->alignEnd()->state(fn (BudgetLine $r) => $r->toMonth(3))->numeric(2)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount')->label('Annual (ZMW)')->numeric(2)->alignEnd()->summarize(Sum::make()->label('')->numeric(2)),
            ])
            ->filters([
                SelectFilter::make('cost_centre_id')->label('Cost centre')->relationship('costCentre', 'name'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add line')
                    ->using(fn (array $data) => $this->getOwnerRecord()->lines()->create(self::prepare($data)))
                    ->visible(fn () => $this->getOwnerRecord()->isDraft()),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (BudgetLine $record, array $data) {
                        $record->update(self::prepare($data));

                        return $record;
                    })
                    ->visible(fn () => $this->getOwnerRecord()->isDraft()),
                DeleteAction::make()->visible(fn () => $this->getOwnerRecord()->isDraft()),
            ])
            ->emptyStateHeading('No lines yet')
            ->emptyStateDescription('Add the income and expenditure expected for the year, by account and cost centre.');
    }
}
