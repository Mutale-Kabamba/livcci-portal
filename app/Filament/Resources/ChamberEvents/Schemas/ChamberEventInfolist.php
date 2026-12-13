<?php

namespace App\Filament\Resources\ChamberEvents\Schemas;

use App\Models\ChamberEvent;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ChamberEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $isEvent = fn (ChamberEvent $record): bool => $record->isEvent();
        $isChamber = fn (ChamberEvent $record): bool => $record->isChamber();

        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('title')->hiddenLabel()->size('lg')->weight('bold'),
                        TextEntry::make('description')->hiddenLabel()->prose(),
                        RepeatableEntry::make('ticketTypes')
                            ->label('Tickets')
                            ->visible($isChamber)
                            ->columns(4)
                            ->schema([
                                TextEntry::make('name')->weight('semibold'),
                                TextEntry::make('price')->formatStateUsing(fn ($state) => (float) $state > 0 ? 'K' . number_format((float) $state, 2) : 'Free'),
                                TextEntry::make('sold')->label('Taken')->state(fn ($record) => $record->sold() . ($record->quantity ? ' / ' . $record->quantity : '')),
                                TextEntry::make('audience_restriction')->label('Who can buy')
                                    ->formatStateUsing(fn ($state) => \App\Models\EventTicketType::RESTRICTIONS[$state] ?? 'Anyone invited')
                                    ->placeholder('Anyone invited'),
                            ]),
                    ]),
                Section::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ImageEntry::make('image_url')->hiddenLabel()->disk('public')->imageHeight(160)->placeholder('No image'),
                        TextEntry::make('kind')->badge()->formatStateUsing(fn (string $state) => ChamberEvent::KINDS[$state] ?? $state)
                            ->color(fn (string $state) => match ($state) {
                                ChamberEvent::KIND_CHAMBER => 'primary',
                                ChamberEvent::KIND_PARTNER => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('when')->label('When')->state(fn (ChamberEvent $record) => $record->whenLabel())->icon(Heroicon::OutlinedCalendarDays),
                        TextEntry::make('venue')->icon(Heroicon::OutlinedMapPin)->visible($isEvent)->placeholder('—'),
                        TextEntry::make('audience')->formatStateUsing(fn ($state) => ChamberEvent::AUDIENCES[$state] ?? $state)->visible($isChamber),
                        TextEntry::make('rsvp_status')->label('Registration')->badge()
                            ->state(fn (ChamberEvent $record) => $record->isRsvpOpen() ? 'Open' : ($record->rsvpClosedReason() ?? 'Closed'))
                            ->color(fn (ChamberEvent $record) => $record->isRsvpOpen() ? 'success' : 'gray')
                            ->visible($isChamber),
                        TextEntry::make('partner_name')->label('Organiser')->visible(fn (ChamberEvent $record) => $record->isPartner()),
                        TextEntry::make('partner_registration_url')->label('Registration link')->url(fn ($state) => $state, true)
                            ->visible(fn (ChamberEvent $record) => $record->isPartner())->placeholder('—'),
                        TextEntry::make('type')->label('Category')->badge()->color('info'),
                        TextEntry::make('external_link')->label('Link')->url(fn ($state) => $state, true)->placeholder('—')
                            ->visible(fn (ChamberEvent $record) => ! $record->isEvent()),
                    ]),
            ]);
    }
}
