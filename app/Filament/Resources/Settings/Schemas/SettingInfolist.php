<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('key')->fontFamily('mono')->weight('bold')->copyable(),
                        TextEntry::make('updated_at')->label('Last edited')->since(),
                        TextEntry::make('value')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
