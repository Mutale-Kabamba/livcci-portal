<?php

namespace App\Filament\Resources\ChamberEvents\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ChamberEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('title')->hiddenLabel()->size('lg')->weight('bold'),
                        TextEntry::make('description')->hiddenLabel()->prose(),
                    ]),
                Section::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ImageEntry::make('image_url')->hiddenLabel()->disk('public')->imageHeight(160)->placeholder('No image'),
                        TextEntry::make('type')->badge()->color('info'),
                        TextEntry::make('event_date')->label('Starts')->date('l, j F Y')->icon(Heroicon::OutlinedCalendarDays),
                        TextEntry::make('event_end_date')->label('Ends')->date('l, j F Y')->placeholder('Same day'),
                        TextEntry::make('external_link')->label('Link')->url(fn ($state) => $state, true)->placeholder('—'),
                    ]),
            ]);
    }
}
