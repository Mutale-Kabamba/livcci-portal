<?php

namespace App\Filament\Resources\ChamberEvents;

use App\Filament\Resources\ChamberEvents\Pages\CreateChamberEvent;
use App\Filament\Resources\ChamberEvents\Pages\EditChamberEvent;
use App\Filament\Resources\ChamberEvents\Pages\ListChamberEvents;
use App\Filament\Resources\ChamberEvents\Pages\ViewChamberEvent;
use App\Filament\Resources\ChamberEvents\Schemas\ChamberEventForm;
use App\Filament\Resources\ChamberEvents\Schemas\ChamberEventInfolist;
use App\Filament\Resources\ChamberEvents\Tables\ChamberEventsTable;
use App\Models\ChamberEvent;
use BackedEnum;
use Filament\Resources\Resource;
use UnitEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ChamberEventResource extends Resource
{
    protected static ?string $model = ChamberEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Events';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ChamberEventForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ChamberEventInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChamberEventsTable::configure($table);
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
            'index' => ListChamberEvents::route('/'),
            'create' => CreateChamberEvent::route('/create'),
            'view' => ViewChamberEvent::route('/{record}'),
            'edit' => EditChamberEvent::route('/{record}/edit'),
        ];
    }
}
