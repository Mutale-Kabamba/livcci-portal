<?php

namespace App\Filament\Resources\ChamberEvents\Tables;

use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventTicket;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ChamberEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount([
                    'tickets as valid_tickets_count' => fn (Builder $q) => $q->where('status', EventTicket::STATUS_VALID),
                    'interests',
                ])
                ->withSum(['orders as revenue' => fn (Builder $q) => $q->where('status', EventOrder::STATUS_PAID)], 'total'))
            ->defaultSort('event_date', 'desc')
            ->columns([
                ImageColumn::make('image_url')
                    ->label('')
                    ->disk('public')
                    ->imageSize(44)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                TextColumn::make('title')
                    ->weight('semibold')
                    ->description(fn ($record): ?string => $record->description ? Str::limit(strip_tags($record->description), 70) : null)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('kind')
                    ->label('Kind')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ChamberEvent::KIND_CHAMBER => 'Chamber event',
                        ChamberEvent::KIND_PARTNER => 'Partner event',
                        default => 'News',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        ChamberEvent::KIND_CHAMBER => 'primary',
                        ChamberEvent::KIND_PARTNER => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (ChamberEvent $record): ?string => $record->type),
                TextColumn::make('event_date')
                    ->label('Date')
                    ->date('D, j M Y')
                    ->description(fn ($record): ?string => $record->event_end_date && ! $record->event_end_date->equalTo($record->event_date)
                        ? 'to ' . $record->event_end_date->format('j M Y')
                        : null)
                    ->sortable(),
                TextColumn::make('registrations')
                    ->label('Registered')
                    ->getStateUsing(function (ChamberEvent $record): ?string {
                        if ($record->isPartner()) {
                            return $record->interests_count . ' interested';
                        }
                        if (! $record->isChamber()) {
                            return null;
                        }

                        return $record->valid_tickets_count . ($record->capacity ? ' / ' . $record->capacity : '');
                    })
                    ->description(fn (ChamberEvent $record): ?string => $record->isChamber() && (float) $record->revenue > 0
                        ? 'K' . number_format((float) $record->revenue, 2) . ' paid'
                        : null)
                    ->placeholder('—'),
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
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')->options([
                    ChamberEvent::KIND_NEWS => 'News',
                    ChamberEvent::KIND_CHAMBER => 'Chamber events',
                    ChamberEvent::KIND_PARTNER => 'Partner events',
                ]),
                Filter::make('upcoming')
                    ->label('Upcoming only')
                    ->query(fn (Builder $query) => $query->upcoming()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(fn (ChamberEvent $record): string => $record->isChamber() ? 'Manage' : 'View'),
                Action::make('viewOnSite')
                    ->label('View on site')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('gray')
                    ->url(fn (ChamberEvent $record): ?string => $record->slug ? $record->publicUrl() : null)
                    ->openUrlInNewTab(),
                EditAction::make()
                    ->visible(fn (ChamberEvent $record): bool => Gate::allows('edit_events') || Gate::allows('manage_event', $record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn (): bool => Gate::allows('edit_events')),
                ]),
            ]);
    }
}
