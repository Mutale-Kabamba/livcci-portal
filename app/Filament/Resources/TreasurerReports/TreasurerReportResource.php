<?php

namespace App\Filament\Resources\TreasurerReports;

use App\Filament\Resources\TreasurerReports\Pages\CreateTreasurerReport;
use App\Filament\Resources\TreasurerReports\Pages\EditTreasurerReport;
use App\Filament\Resources\TreasurerReports\Pages\ListTreasurerReports;
use App\Filament\Resources\TreasurerReports\Pages\ViewTreasurerReport;
use App\Models\FinancialYear;
use App\Models\TreasurerReport;
use App\Services\Finance\YearEndService;
use Barryvdh\DomPDF\Facade\Pdf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class TreasurerReportResource extends Resource
{
    protected static ?string $model = TreasurerReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 13;

    protected static ?string $navigationLabel = "Treasurer's AGM report";

    protected static ?string $modelLabel = "Treasurer's report";

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    private const HINTS = [
        'introduction' => 'Purpose of the report, the year in brief.',
        'highlights' => 'What went well: income growth, new revenue streams, cost savings. The figures below are added automatically.',
        'challenges' => 'Arrears, cash flow, donor delays, cost pressures.',
        'outlook' => 'The coming year: budget, fundraising plans, progress to the 45% non-dues target.',
        'recommendations' => 'Motions for the AGM: adopt the audited accounts, appoint auditors, subscription rates.',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                Select::make('financial_year_id')->label('Financial year')->required()
                    ->options(fn () => FinancialYear::orderByDesc('year')->get()->mapWithKeys(fn ($y) => [$y->id => $y->label() . ' (' . (FinancialYear::STATUSES[$y->status] ?? $y->status) . ')']))
                    ->unique(ignoreRecord: true)->disabledOn('edit'),
                DatePicker::make('presented_on')->label('AGM date')->native(false),
                TextInput::make('presented_by')->label('Presented by')->default(fn () => auth()->user()?->name),
                Select::make('status')->options(TreasurerReport::STATUSES)->default(TreasurerReport::DRAFT)->required(),
            ]),
            Section::make('Narrative')->description('Your words; the financial tables are added from the books when the report is printed.')->schema(
                collect(TreasurerReport::SECTIONS)->map(fn ($label, $key) => Textarea::make($key)->label($label)->rows(5)->helperText(self::HINTS[$key]))->values()->all()
            ),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextEntry::make('financialYear.year')->label('Year')->formatStateUsing(fn ($state) => "FY {$state}"),
                TextEntry::make('presented_on')->label('AGM date')->date('d M Y')->placeholder('-'),
                TextEntry::make('presented_by')->placeholder('-'),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => TreasurerReport::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === TreasurerReport::FINAL ? 'success' : 'gray'),
            ]),
            Section::make('Narrative')->collapsible()->schema(
                collect(TreasurerReport::SECTIONS)->map(fn ($label, $key) => TextEntry::make($key)->label($label)->placeholder('Not written yet.')->prose()->formatStateUsing(fn ($state) => nl2br(e($state)))->html())->values()->all()
            ),
            Section::make('Figures from the books')->schema([
                ViewEntry::make('figures')->hiddenLabel()->view('filament.admin.finance.agm-figures'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('financialYear'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('financialYear.year')->label('Year')->formatStateUsing(fn ($state) => "FY {$state}")->weight('semibold'),
                TextColumn::make('presented_on')->label('AGM date')->date('d M Y')->placeholder('-'),
                TextColumn::make('presented_by')->placeholder('-'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => TreasurerReport::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => $state === TreasurerReport::FINAL ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label('Last edited')->since(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), self::pdfAction()]);
    }

    public static function pdfAction(): Action
    {
        return Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
            ->action(fn (TreasurerReport $record) => self::pdf($record));
    }

    public static function pdf(TreasurerReport $report)
    {
        $report->loadMissing('financialYear');
        $pdf = Pdf::loadView('pdfs.treasurer-report', [
            'report' => $report,
            'f' => app(YearEndService::class)->agmFigures($report->financialYear),
        ])->setPaper('a4');

        return response()->streamDownload(fn () => print($pdf->output()), "treasurers-report-{$report->financialYear->year}.pdf");
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTreasurerReports::route('/'),
            'create' => CreateTreasurerReport::route('/create'),
            'view' => ViewTreasurerReport::route('/{record}'),
            'edit' => EditTreasurerReport::route('/{record}/edit'),
        ];
    }
}
