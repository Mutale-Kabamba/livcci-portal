<?php

namespace App\Filament\Resources\FinancialYears;

use App\Filament\Pages\FinancialStatements;
use App\Filament\Pages\TrialBalance;
use App\Filament\Resources\FinancialYears\Pages\ManageFinancialYears;
use App\Models\FinanceAuditLog;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use App\Services\Finance\YearEndService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
                TextColumn::make('audit_opinion')->label('Audit')->placeholder('-')
                    ->formatStateUsing(fn ($state) => FinancialYear::OPINIONS[$state] ?? $state)
                    ->description(fn (FinancialYear $r) => $r->auditor_name ? $r->auditor_name . ' · ' . $r->audit_signed_on?->format('d M Y') : null),
                TextColumn::make('closer.name')->label('Closed by')->placeholder('-')
                    ->description(fn (FinancialYear $r) => $r->closed_at?->format('d M Y')),
            ])
            ->recordActions([
                Action::make('trialBalance')->label('Trial balance')->icon(Heroicon::OutlinedScale)->color('gray')
                    ->url(fn (FinancialYear $r) => TrialBalance::getUrl(['year' => $r->year])),
                Action::make('statements')->label('Statements')->icon(Heroicon::OutlinedDocumentChartBar)->color('gray')
                    ->url(fn (FinancialYear $r) => FinancialStatements::getUrl(['year' => $r->year])),
                Action::make('close')->label('Year-end close')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->visible(fn (FinancialYear $r) => $r->isOpen())
                    ->modalHeading(fn (FinancialYear $r) => "Close {$r->label()}")
                    ->modalDescription('Once closed, nothing more can be posted to this year; late items are booked in the current year. The headline figures are saved so any later change can be spotted.')
                    ->modalContent(fn (FinancialYear $r) => view('filament.admin.finance.year-end-checklist', ['checks' => app(YearEndService::class)->checklist($r)]))
                    ->modalSubmitActionLabel('Close the year')
                    ->action(function (FinancialYear $record) {
                        try {
                            app(YearEndService::class)->close($record, auth()->user());
                            Notification::make()->success()->title("{$record->label()} closed")->body('Upload the auditors\' report when it is signed.')->send();
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title('The year cannot be closed yet')->body(collect($e->errors())->flatten()->implode(' '))->persistent()->send();
                        }
                    }),
                Action::make('audited')->label('Record audit')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (FinancialYear $r) => $r->status === FinancialYear::CLOSED)
                    ->modalDescription('Upload the signed auditors\' report. The year is then marked audited and can never be reopened.')
                    ->schema([
                        TextInput::make('auditor_name')->label('Audit firm')->required(),
                        Select::make('audit_opinion')->label('Opinion')->options(FinancialYear::OPINIONS)->default('unmodified')->required(),
                        DatePicker::make('audit_signed_on')->label('Report signed on')->required()->native(false),
                        FileUpload::make('audit_report_path')->label("Auditors' report (PDF)")->disk('local')->directory('finance/audit')->acceptedFileTypes(['application/pdf'])->maxSize(20480)->required(),
                        FileUpload::make('audited_statements_path')->label('Signed financial statements (PDF, optional)')->disk('local')->directory('finance/audit')->acceptedFileTypes(['application/pdf'])->maxSize(20480),
                    ])
                    ->action(function (FinancialYear $record, array $data) {
                        app(YearEndService::class)->markAudited($record, $data, auth()->user());
                        Notification::make()->success()->title("{$record->label()} marked audited")->send();
                    }),
                Action::make('auditReport')->label("Auditors' report")->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->visible(fn (FinancialYear $r) => $r->audit_report_path && Storage::disk('local')->exists($r->audit_report_path))
                    ->action(fn (FinancialYear $r) => Storage::disk('local')->download($r->audit_report_path, "auditors-report-{$r->year}.pdf")),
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
