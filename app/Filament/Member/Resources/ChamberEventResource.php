<?php

namespace App\Filament\Member\Resources;

use App\Filament\Member\Resources\ChamberEventResource\Pages\ListChamberEvents;
use App\Models\ChamberEvent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ChamberEventResource extends Resource
{
    protected static ?string $model = ChamberEvent::class;

    protected static ?string $slug = 'chamber-events';

    protected static ?string $navigationLabel = 'News & Events';

    protected static ?string $modelLabel = 'Event';

    protected static ?string $pluralModelLabel = 'News & Events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Network';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->latest('event_date');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('event_date')
                            ->date()
                            ->badge()
                            ->color('primary')
                            ->grow(false),
                        TextColumn::make('type')
                            ->badge()
                            ->color('info')
                            ->grow(false),
                    ]),
                    TextColumn::make('title')
                        ->searchable()
                        ->weight('bold')
                        ->size('md')
                        ->wrap(),
                    TextColumn::make('location')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->size('xs')
                        ->color('gray')
                        ->searchable(),
                    TextColumn::make('description')
                        ->limit(110)
                        ->size('xs')
                        ->color('gray')
                        ->wrap(),
                ])->space(2),
            ])
            ->recordActions([
                Action::make('openLink')
                    ->label('Event Details')
                    ->button()
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (ChamberEvent $record): bool => ! blank($record->external_link))
                    ->url(fn (ChamberEvent $record): string => (string) $record->external_link)
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChamberEvents::route('/'),
        ];
    }
}
