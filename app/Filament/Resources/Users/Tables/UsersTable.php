<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->weight('semibold')
                    ->description(fn ($record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => \App\Filament\Resources\Users\Schemas\UserForm::ROLES[$state] ?? ($state ? ucwords(str_replace('_', ' ', $state)) : 'Member'))
                    ->color(fn (?string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'treasurer', 'finance', 'finance_officer' => 'success',
                        'media', 'media_officer', 'media_communication' => 'info',
                        'secretariat' => 'warning',
                        'events', 'events_manager', 'event_staff' => 'primary',
                        default => 'gray',
                    })
                    ->placeholder('Member'),
                IconColumn::make('is_admin')
                    ->label('Admin access')
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->email_verified_at !== null)
                    ->alignCenter(),
                TextColumn::make('business_profiles_count')
                    ->label('Businesses')
                    ->counts('businessProfiles')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->date('j M Y')
                    ->sortable(),
                TextColumn::make('google_id')
                    ->label('Google sign-in')
                    ->formatStateUsing(fn ($state): string => filled($state) ? 'Linked' : '')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
