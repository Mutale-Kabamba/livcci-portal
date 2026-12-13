<?php

namespace App\Filament\Resources\ChamberEvents;

use App\Filament\Resources\ChamberEvents\Pages\CheckInEvent;
use App\Filament\Resources\ChamberEvents\Pages\CreateChamberEvent;
use App\Filament\Resources\ChamberEvents\Pages\EditChamberEvent;
use App\Filament\Resources\ChamberEvents\Pages\ListChamberEvents;
use App\Filament\Resources\ChamberEvents\Pages\ViewChamberEvent;
use App\Filament\Resources\ChamberEvents\RelationManagers\AttendeesRelationManager;
use App\Filament\Resources\ChamberEvents\RelationManagers\InterestsRelationManager;
use App\Filament\Resources\ChamberEvents\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\ChamberEvents\RelationManagers\StaffRelationManager;
use App\Filament\Resources\ChamberEvents\Schemas\ChamberEventForm;
use App\Filament\Resources\ChamberEvents\Schemas\ChamberEventInfolist;
use App\Filament\Resources\ChamberEvents\Tables\ChamberEventsTable;
use App\Models\ChamberEvent;
use App\Models\EventStaff;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * News posts and events. Media and events managers create and edit; anyone assigned to an event
 * (manager / front desk / check-in) sees only their events, through the event's dashboard.
 */
class ChamberEventResource extends Resource
{
    protected static ?string $model = ChamberEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Events';

    protected static ?string $navigationLabel = 'News & Events';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_admin && (
            ! in_array($user->roleKey(), ['event_staff'], true)
            || EventStaff::where('user_id', $user->id)->exists()
        );
    }

    public static function canCreate(): bool
    {
        return Gate::allows('edit_events');
    }

    public static function canEdit(Model $record): bool
    {
        return Gate::allows('edit_events') || Gate::allows('manage_event', $record);
    }

    public static function canDelete(Model $record): bool
    {
        return Gate::allows('edit_events');
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        return $user !== null && (static::seesEverything() || Gate::allows('check_in_event', $record));
    }

    /** Event staff without a content or events role see only the events they work on. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! static::seesEverything()) {
            $query->whereIn('id', EventStaff::where('user_id', auth()->id())->select('chamber_event_id'));
        }

        return $query;
    }

    private static function seesEverything(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_admin && $user->roleKey() !== 'event_staff';
    }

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
            OrdersRelationManager::class,
            AttendeesRelationManager::class,
            InterestsRelationManager::class,
            StaffRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [\App\Filament\Resources\ChamberEvents\Widgets\EventStatsOverview::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChamberEvents::route('/'),
            'create' => CreateChamberEvent::route('/create'),
            'view' => ViewChamberEvent::route('/{record}'),
            'edit' => EditChamberEvent::route('/{record}/edit'),
            'check-in' => CheckInEvent::route('/{record}/check-in'),
        ];
    }
}
