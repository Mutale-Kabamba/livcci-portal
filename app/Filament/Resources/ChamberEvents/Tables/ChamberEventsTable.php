<?php

namespace App\Filament\Resources\ChamberEvents\Tables;

use App\Models\ChamberEvent;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ChamberEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('event_date', 'desc')
            ->columns([
                ImageColumn::make('image_url')
                    ->label('')
                    ->disk('public')
                    ->imageSize(44)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                TextColumn::make('title')
                    ->weight('semibold')
                    ->description(fn ($record): ?string => $record->description ? \Illuminate\Support\Str::limit(strip_tags($record->description), 70) : null)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')
                    ->badge()
                    ->color('info'),
                TextColumn::make('event_date')
                    ->label('Date')
                    ->date('D, j M Y')
                    ->description(fn ($record): ?string => $record->event_end_date && ! $record->event_end_date->equalTo($record->event_date)
                        ? 'to ' . $record->event_end_date->format('j M Y')
                        : null)
                    ->sortable(),
                TextColumn::make('timing')
                    ->label('When')
                    ->badge()
                    ->getStateUsing(fn ($record): string => match (true) {
                        ! $record->event_date => 'Unscheduled',
                        ($record->event_end_date ?? $record->event_date)->endOfDay()->isPast() => 'Past',
                        $record->event_date->isToday() || ($record->event_date->isPast()) => 'Ongoing',
                        default => 'Upcoming',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Upcoming' => 'success',
                        'Ongoing' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('external_link')
                    ->label('Link')
                    ->formatStateUsing(fn (): string => 'Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn ($record): ?string => $record->external_link, shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('viewOnSite')
                    ->label('View on site')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('gray')
                    ->url(fn (ChamberEvent $record): ?string => $record->slug ? route('news.show', $record->slug) : null)
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
