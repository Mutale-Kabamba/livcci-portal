<?php

namespace App\Filament\Resources\BusinessPayments;

use App\Filament\Resources\BusinessPayments\Pages\CreateBusinessPayment;
use App\Filament\Resources\BusinessPayments\Pages\EditBusinessPayment;
use App\Filament\Resources\BusinessPayments\Pages\ListBusinessPayments;
use App\Filament\Resources\BusinessPayments\Pages\ViewBusinessPayment;
use App\Filament\Resources\BusinessPayments\Schemas\BusinessPaymentForm;
use App\Filament\Resources\BusinessPayments\Schemas\BusinessPaymentInfolist;
use App\Filament\Resources\BusinessPayments\Tables\BusinessPaymentsTable;
use App\Models\BusinessPayment;
use BackedEnum;
use Filament\Resources\Resource;
use UnitEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BusinessPaymentResource extends Resource
{
    protected static ?string $model = BusinessPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function form(Schema $schema): Schema
    {
        return BusinessPaymentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BusinessPaymentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BusinessPaymentsTable::configure($table);
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return ! $record->isLocked() && parent::canEdit($record);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return ! $record->isLocked() && parent::canDelete($record);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinessPayments::route('/'),
            'create' => CreateBusinessPayment::route('/create'),
            'view' => ViewBusinessPayment::route('/{record}'),
            'edit' => EditBusinessPayment::route('/{record}/edit'),
        ];
    }
}
