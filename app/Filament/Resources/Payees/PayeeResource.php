<?php

namespace App\Filament\Resources\Payees;

use App\Filament\Resources\Payees\Pages\ManagePayees;
use App\Models\Account;
use App\Models\Payee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class PayeeResource extends Resource
{
    protected static ?string $model = Payee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 21;

    protected static ?string $navigationLabel = 'Payees';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Payee')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(255),
                Select::make('kind')->options(Payee::KINDS)->default('supplier')->required(),
                TextInput::make('tpin')->label('TPIN')->maxLength(30),
                Select::make('default_account_id')->label('Usual expense account')
                    ->options(fn () => Account::options())->searchable()
                    ->helperText('Filled in on new vouchers for this payee.'),
                TextInput::make('phone')->tel()->maxLength(40),
                TextInput::make('email')->email(),
            ]),
            Section::make('How to pay them')->columns(2)->columnSpanFull()->schema([
                TextInput::make('bank_name'),
                TextInput::make('bank_branch'),
                TextInput::make('bank_account_number'),
                TextInput::make('mobile_money_number')->maxLength(40),
                Textarea::make('notes')->columnSpanFull(),
                Toggle::make('is_active')->label('Active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (Payee $r) => $r->tpin ? 'TPIN ' . $r->tpin : null),
                TextColumn::make('kind')->badge()->formatStateUsing(fn ($state) => Payee::KINDS[$state] ?? $state)->color('gray'),
                TextColumn::make('bank_name')->label('Bank')->description(fn (Payee $r) => $r->bank_account_number)->placeholder('-'),
                TextColumn::make('mobile_money_number')->label('Mobile money')->placeholder('-'),
                TextColumn::make('paid_total')->label('Paid to date')->money('ZMW')->alignEnd()
                    ->state(fn (Payee $r) => (float) $r->vouchers()->where('status', 'paid')->sum('amount')),
                IconColumn::make('is_active')->label('Active')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('kind')->options(Payee::KINDS),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePayees::route('/'),
        ];
    }
}
