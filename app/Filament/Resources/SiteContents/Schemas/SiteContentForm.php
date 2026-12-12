<?php

namespace App\Filament\Resources\SiteContents\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SiteContentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page section')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('page')
                            ->required()
                            ->datalist(['home', 'about', 'leadership', 'membership', 'strategic-goals']),
                        TextInput::make('section')
                            ->required(),
                        Textarea::make('content')
                            ->label('Content (JSON)')
                            ->helperText('Structured content used by the public site. Keep the same keys; only edit the text values.')
                            ->rows(18)
                            ->extraInputAttributes(['class' => 'font-mono text-xs'])
                            ->formatStateUsing(fn ($state): string => is_array($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                                : (string) $state)
                            ->dehydrateStateUsing(fn (?string $state) => json_decode((string) $state, true))
                            ->rule('json')
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
