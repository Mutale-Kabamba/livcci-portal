<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Schemas\UserForm;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')->weight('bold'),
                        TextEntry::make('email')->icon(Heroicon::OutlinedEnvelope)->copyable(),
                        TextEntry::make('role')->badge()
                            ->formatStateUsing(fn (?string $state): string => UserForm::ROLES[$state] ?? ($state ? ucwords(str_replace('_', ' ', $state)) : 'Member'))
                            ->placeholder('Member'),
                        IconEntry::make('is_admin')->label('Admin portal access')->boolean(),
                        TextEntry::make('email_verified_at')->label('Email verified')->dateTime('j M Y, H:i')->placeholder('Not verified'),
                        TextEntry::make('google_id')->label('Google sign-in')->formatStateUsing(fn ($state) => filled($state) ? 'Linked' : '')->placeholder('Not linked'),
                        TextEntry::make('created_at')->label('Joined')->date('j M Y'),
                        TextEntry::make('updated_at')->label('Last updated')->since(),
                    ]),
            ]);
    }
}
