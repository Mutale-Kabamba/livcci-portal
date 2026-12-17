<?php

namespace App\Filament\Resources\FinancialYears;

use App\Filament\Pages\TrialBalance;
use App\Filament\Resources\FinancialYears\Pages\ManageFinancialYears;
use App\Models\FinanceAuditLog;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class FinancialYearResource extends Resource
{
    protected static ?string $model = FinancialYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 14;

    protected static ?string $navigationLabel = 'Financial years';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('year')->label('Year (January to December)')->numeric()->minValue(2000)->maxValue(2100)
                ->required()->unique(ignoreRecord: true)->default(now()->year),
            Textarea::make('notes'),
        ]);
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->label('Open a year')
            ->mutateDataUsing(fn (array $data) => $data + [
                'starts_on' => Carbon::create((int) $data['year'], 1, 1)->toDateString(),
                'ends_on' => Carbon::create((int) $data['year'], 12, 31)->toDateString(),
                'status' => FinancialYear::OPEN,
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('year', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'entries',
                'entries as draft_count' => fn ($q) => $q->where('status', JournalEntry::DRAFT),
            ]))
            ->columns([
                TextColumn::make('year')->formatStateUsing(fn ($state) => "FY $state")->weight('semibold'),
                TextColumn::make('period')->state(fn (FinancialYear $r) => $r->starts_on->format('d M Y') . ' – ' . $r->ends_on->format('d M Y')),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => FinancialYear::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'open' => 'success', 'closed' => 'warning', default => 'gray' }),
                TextColumn::make('entries_count')->label('Entries')->alignEnd(),
                TextColumn::make('draft_count')->label('Drafts')->alignEnd()->color(fn ($state) => $state ? 'warning' : null),
                TextColumn::make('closer.name')->label('Closed by')->placeholder('-')
                    ->description(fn (FinancialYear $r) => $r->closed_at?->format('d M Y')),
            ])
            ->recordActions([
                Action::make('trialBalance')->label('Trial balance')->icon(Heroicon::OutlinedScale)->color('gray')
                    ->url(fn (FinancialYear $r) => TrialBalance::getUrl(['year' => $r->year])),
                Action::make('close')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->visible(fn (FinancialYear $r) => $r->isOpen())
                    ->requiresConfirmation()
                    ->modalDescription('No entries can be posted to a closed year. Late transactions are booked in the current year instead.')
                    ->action(function (FinancialYear $record) {
                        if ($record->entries()->where('status', JournalEntry::DRAFT)->exists()) {
                            Notification::make()->danger()->title('Post or delete the draft entries in this year first.')->send();

                            return;
                        }
                        $record->update(['status' => FinancialYear::CLOSED, 'closed_by' => auth()->id(), 'closed_at' => now()]);
                        FinanceAuditLog::record('year.closed', "Closed {$record->label()}", $record);
                        Notification::make()->success()->title("{$record->label()} closed")->send();
                    }),
                Action::make('reopen')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('gray')
                    ->visible(fn (FinancialYear $r) => $r->status === FinancialYear::CLOSED)
                    ->schema([Textarea::make('reason')->required()])
                    ->action(function (FinancialYear $record, array $data) {
                        $record->update(['status' => FinancialYear::OPEN, 'closed_by' => null, 'closed_at' => null]);
                        FinanceAuditLog::record('year.reopened', "Reopened {$record->label()}: {$data['reason']}", $record);
                        Notification::make()->success()->title("{$record->label()} reopened")->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFinancialYears::route('/'),
        ];
    }
}
