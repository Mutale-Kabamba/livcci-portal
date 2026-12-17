<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Models\BusinessProfile;
use App\Models\Customer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Revenue & grants';

    protected static ?int $navigationSort = 42;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('business_profile_id')->label('Member business (optional)')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => BusinessProfile::where('company_name', 'like', "%{$search}%")->limit(20)->pluck('company_name', 'id'))
                ->getOptionLabelUsing(fn ($value) => BusinessProfile::withTrashed()->find($value)?->company_name)
                ->unique(ignoreRecord: true)
                ->live()
                ->afterStateUpdated(function ($state, Set $set) {
                    if ($profile = BusinessProfile::find($state)) {
                        $set('name', $profile->company_name);
                        $set('email', $profile->contact_email);
                        $set('tpin', $profile->tpin);
                    }
                })
                ->helperText('Members in good standing get member prices.')
                ->columnSpanFull(),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('contact_person'),
            TextInput::make('email')->email(),
            TextInput::make('phone')->tel()->maxLength(40),
            TextInput::make('tpin')->label('TPIN')->maxLength(30),
            TextInput::make('address'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (Customer $r) => $r->contact_person),
                IconColumn::make('business_profile_id')->label('Member')->icon(fn ($state) => $state ? Heroicon::OutlinedCheckBadge : null)->alignCenter(),
                TextColumn::make('email')->placeholder('-')->toggleable(),
                TextColumn::make('phone')->placeholder('-')->toggleable(),
                TextColumn::make('balance')->label('Owes')->alignEnd()->money('ZMW')->state(fn (Customer $r) => $r->balance())
                    ->color(fn ($state) => $state > 0 ? 'warning' : null),
            ])
            ->recordActions([
                Action::make('invoices')->icon(Heroicon::OutlinedDocumentText)->color('gray')
                    ->url(fn (Customer $r) => SalesInvoiceResource::getUrl('index', ['filters' => ['customer_id' => ['value' => $r->id]]])),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
