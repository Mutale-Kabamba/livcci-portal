<?php

namespace App\Filament\Resources\Grants;

use App\Filament\Resources\Grants\Pages\CreateGrant;
use App\Filament\Resources\Grants\Pages\EditGrant;
use App\Filament\Resources\Grants\Pages\ListGrants;
use App\Filament\Resources\Grants\Pages\ViewGrant;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Models\Account;
use App\Models\Grant;
use App\Services\Finance\GrantService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class GrantResource extends Resource
{
    protected static ?string $model = Grant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 44;

    protected static ?string $navigationLabel = 'Grants & projects';

    protected static ?string $recordTitleAttribute = 'title';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Grant')->columns(3)->schema([
                TextInput::make('title')->required()->maxLength(255)->columnSpan(2),
                Select::make('status')->options(Grant::STATUSES)->default('proposal')->required(),
                TextInput::make('donor')->required(),
                TextInput::make('reference')->label("Donor's reference"),
                TextInput::make('amount')->label('Amount requested / awarded (ZMW)')->numeric()->minValue(0)->required(),
                DatePicker::make('starts_on')->native(false),
                DatePicker::make('ends_on')->native(false),
                DatePicker::make('report_due_on')->label('Next report due')->native(false),
                Toggle::make('is_restricted')->label('Restricted funds')->default(true)
                    ->helperText('Held as a liability and released to income as they are spent.'),
                TextInput::make('admin_fee_rate')->label('Indirect admin fee (% of direct costs)')->numeric()->minValue(0)->maxValue(100)->default(0),
                Textarea::make('notes')->columnSpanFull(),
                FileUpload::make('proposal_path')->label('Proposal')->disk('local')->directory('grants')->maxSize(20480),
                FileUpload::make('agreement_path')->label('Grant agreement')->disk('local')->directory('grants')->maxSize(20480),
            ]),
            Section::make('Project budget (as agreed with the donor)')->schema([
                Repeater::make('budgetLines')->relationship()->hiddenLabel()->orderColumn('sort')->columns(12)->defaultItems(0)->addActionLabel('Add budget line')
                    ->schema([
                        Select::make('account_id')->label('Expense account')
                            ->options(fn () => collect(Account::options())->only([Account::TYPES['expense']])->all())
                            ->searchable()->required()->columnSpan(5),
                        TextInput::make('description')->columnSpan(5),
                        TextInput::make('amount')->numeric()->minValue(0)->required()->columnSpan(2),
                    ]),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextEntry::make('donor'),
                TextEntry::make('reference')->placeholder('-'),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => Grant::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Grant::STATUS_COLORS[$state] ?? 'gray'),
                TextEntry::make('costCentre.code')->label('Cost centre')
                    ->url(fn (Grant $r) => JournalEntryResource::getUrl('index', ['filters' => ['cost_centre' => ['value' => $r->cost_centre_id]]])),
                TextEntry::make('period')->state(fn (Grant $r) => $r->starts_on ? $r->starts_on->format('d M Y') . ' – ' . ($r->ends_on?->format('d M Y') ?? '…') : null)->placeholder('-'),
                TextEntry::make('report_due_on')->label('Next report due')->date('d M Y')->placeholder('-')
                    ->color(fn (Grant $r) => $r->report_due_on?->isPast() ? 'danger' : null),
                TextEntry::make('restricted')->state(fn (Grant $r) => $r->is_restricted ? 'Restricted' : 'Unrestricted'),
                TextEntry::make('admin_fee_rate')->label('Admin fee')->suffix('%'),
            ]),
            Section::make('Financial report')->schema([
                ViewEntry::make('report')->hiddenLabel()->view('filament.admin.finance.grant-report'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->weight('semibold')->description(fn (Grant $r) => $r->donor)->wrap(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Grant::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Grant::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('amount')->label('Award')->money('ZMW')->alignEnd(),
                TextColumn::make('received')->alignEnd()->money('ZMW')->state(fn (Grant $r) => app(GrantService::class)->summary($r)['received']),
                TextColumn::make('spent')->alignEnd()->money('ZMW')->state(fn (Grant $r) => app(GrantService::class)->summary($r)['total_costs']),
                TextColumn::make('ends_on')->label('Ends')->date('d M Y')->placeholder('-'),
                TextColumn::make('report_due_on')->label('Report due')->date('d M Y')->placeholder('-')
                    ->color(fn (Grant $r) => $r->report_due_on?->isPast() ? 'danger' : null),
            ])
            ->filters([SelectFilter::make('status')->options(Grant::STATUSES)])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGrants::route('/'),
            'create' => CreateGrant::route('/create'),
            'view' => ViewGrant::route('/{record}'),
            'edit' => EditGrant::route('/{record}/edit'),
        ];
    }
}
