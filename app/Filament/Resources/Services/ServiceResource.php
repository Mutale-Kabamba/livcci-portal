<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\ManageServices;
use App\Models\Account;
use App\Models\CostCentre;
use App\Models\Service;
use BackedEnum;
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
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 43;

    protected static ?string $navigationLabel = 'Services & fees';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        $defaultAccount = ['bds' => 'bds_income', 'training' => 'bds_income', 'sponsorship' => 'event_sponsorship', 'advertising' => null, 'venue' => 'other_income', 'other' => 'other_income'];

        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('category')->options(Service::CATEGORIES)->default('bds')->required()->live()
                ->afterStateUpdated(function ($state, $set) use ($defaultAccount) {
                    if ($key = $defaultAccount[$state] ?? null) {
                        $set('account_id', Account::system($key)->id);
                    }
                }),
            TextInput::make('price')->label('Price (ZMW)')->numeric()->minValue(0)->required(),
            TextInput::make('member_price')->label('Member price (ZMW)')->numeric()->minValue(0)->helperText('Leave empty if members pay the same.'),
            TextInput::make('unit')->default('each')->placeholder('each, day, participant, page'),
            Select::make('account_id')->label('Income account')
                ->options(fn () => collect(Account::options())->only([Account::TYPES['income']])->all())
                ->default(fn () => Account::system('bds_income')->id)->searchable()->required(),
            Select::make('cost_centre_id')->label('Cost centre')
                ->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()]))
                ->default(fn () => CostCentre::byCode('BDS')?->id),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')->description(fn (Service $r) => $r->description)->wrap(),
                TextColumn::make('category')->badge()->formatStateUsing(fn ($state) => Service::CATEGORIES[$state] ?? $state)->color('gray'),
                TextColumn::make('price')->money('ZMW')->alignEnd()->description(fn (Service $r) => 'per ' . $r->unit),
                TextColumn::make('member_price')->label('Members')->money('ZMW')->alignEnd()->placeholder('Same'),
                TextColumn::make('account.code')->label('Account'),
                IconColumn::make('is_active')->label('Active')->boolean()->alignCenter(),
            ])
            ->filters([SelectFilter::make('category')->options(Service::CATEGORIES)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageServices::route('/')];
    }
}
