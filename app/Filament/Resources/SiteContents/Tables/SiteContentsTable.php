<?php

namespace App\Filament\Resources\SiteContents\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteContentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('page')
            ->defaultGroup('page')
            ->columns([
                TextColumn::make('page')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => ucwords(str_replace('-', ' ', (string) $state)))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('section')
                    ->weight('semibold')
                    ->formatStateUsing(fn (?string $state): string => ucwords(str_replace(['_', '-'], ' ', (string) $state)))
                    ->searchable(),
                TextColumn::make('preview')
                    ->label('Content')
                    ->color('gray')
                    ->getStateUsing(function ($record): string {
                        $c = $record->content;
                        $text = is_array($c) ? ($c['title'] ?? $c['heading'] ?? $c['text'] ?? collect($c)->flatten()->filter(fn ($v) => is_string($v))->first() ?? '') : (string) $c;

                        return \Illuminate\Support\Str::limit(strip_tags((string) $text), 80);
                    })
                    ->wrap(),
                TextColumn::make('updated_at')
                    ->label('Last edited')
                    ->since()
                    ->sortable(),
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
