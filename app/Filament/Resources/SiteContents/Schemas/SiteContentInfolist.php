<?php

namespace App\Filament\Resources\SiteContents\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiteContentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('page')->badge()->color('info'),
                        TextEntry::make('section')->weight('bold'),
                        TextEntry::make('updated_at')->label('Last edited')->since(),
                        TextEntry::make('content')
                            ->label('Content')
                            ->fontFamily('mono')
                            ->size('xs')
                            ->state(fn ($record): string => json_encode($record->content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                            ->extraAttributes(['class' => 'whitespace-pre-wrap'])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
