<?php

namespace App\Filament\Resources\ChamberEvents\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ChamberEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Event details')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('type')
                            ->options([
                                'News' => 'News',
                                'Workshop' => 'Workshop',
                                'Expo' => 'Expo',
                                'Networking' => 'Networking',
                                'Conference' => 'Conference',
                                'Training' => 'Training',
                                'Meeting' => 'Meeting',
                                'AGM' => 'AGM',
                            ])
                            ->native(false)
                            ->searchable()
                            ->required(),
                        TextInput::make('external_link')
                            ->label('Registration / info link')
                            ->url()
                            ->prefixIcon(Heroicon::OutlinedLink)
                            ->placeholder('https://'),
                        DatePicker::make('event_date')
                            ->label('Starts')
                            ->native(false)
                            ->required(),
                        DatePicker::make('event_end_date')
                            ->label('Ends')
                            ->native(false)
                            ->afterOrEqual('event_date')
                            ->helperText('Leave blank for a one-day event.'),
                        Textarea::make('description')
                            ->required()
                            ->rows(6)
                            ->columnSpanFull(),
                    ]),

                Section::make('Cover image')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('image_url')
                            ->hiddenLabel()
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('events')
                            ->maxSize(4096)
                            ->helperText('Landscape image, up to 4 MB.'),
                    ]),
            ]);
    }
}
