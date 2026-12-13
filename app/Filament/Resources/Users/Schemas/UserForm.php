<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserForm
{
    /** Roles recognised by the gates in AppServiceProvider. */
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'finance_officer' => 'Finance Officer',
        'media_officer' => 'Media & Communication',
        'secretariat' => 'Secretariat',
        'events_manager' => 'Events Manager',
        // Sees only the events they are assigned to (front desk / check-in).
        'event_staff' => 'Event Staff',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Account')
                    ->description('Name and sign-in details.')
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->prefixIcon(Heroicon::OutlinedEnvelope)
                            ->unique(ignoreRecord: true)
                            ->required()
                            ->maxLength(255),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->rule(\Illuminate\Validation\Rules\Password::defaults())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'At least 8 characters with upper and lower case letters, a number and a symbol.'
                                : 'Leave blank to keep the current password.')
                            ->columnSpanFull(),
                        DateTimePicker::make('email_verified_at')
                            ->label('Email verified at')
                            ->native(false)
                            ->helperText('Clear to require the user to verify again.'),
                    ]),

                Section::make('Access')
                    ->description('What this person can do in the admin portal.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_admin')
                            ->label('Admin portal access')
                            ->helperText('Members only need the member portal.')
                            ->live(),
                        Select::make('role')
                            ->options(self::ROLES)
                            ->placeholder('No staff role')
                            ->native(false)
                            ->visible(fn ($get): bool => (bool) $get('is_admin'))
                            ->helperText('Controls which admin sections are visible.'),
                    ]),
            ]);
    }
}
