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
use Filament\Tables\Columns\ImageColumn;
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
                    ImageColumn::make('image_url')
                        ->disk('public')
                        ->imageHeight(140)
                        ->width('100%')
                        ->extraImgAttributes(['class' => 'w-full object-cover rounded-xl']),
                    Split::make([
                        TextColumn::make('event_date')
                            ->date('D, j M Y')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->size('xs')
                            ->weight('semibold')
                            ->color('primary'),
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
                    TextColumn::make('description')
                        ->limit(110)
                        ->size('sm')
                        ->color('gray')
                        ->wrap(),
                ])->space(2),
            ])
            ->recordActions([
                Action::make('openLink')
                    ->label(fn (ChamberEvent $record): string => $record->isRsvpOpen() ? 'Get tickets' : 'Event Details')
                    ->button()
                    ->color(fn (ChamberEvent $record): string => $record->isRsvpOpen() ? 'primary' : 'gray')
                    ->icon(fn (ChamberEvent $record) => $record->isRsvpOpen() ? Heroicon::OutlinedTicket : Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (ChamberEvent $record): bool => $record->isEvent() || ! blank($record->external_link))
                    ->url(fn (ChamberEvent $record): string => $record->isEvent() ? $record->publicUrl() : (string) $record->external_link)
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
