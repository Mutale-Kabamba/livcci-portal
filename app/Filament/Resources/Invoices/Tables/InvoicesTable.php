<?php

namespace App\Filament\Resources\Invoices\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('profile'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice')
                    ->weight('semibold')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('profile.company_name')
                    ->label('Business')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->money('ZMW')
                    ->weight('semibold')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Paid' => 'success',
                        'Partially Paid' => 'info',
                        'Pending Verification' => 'warning',
                        'Unpaid' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('due_date')
                    ->label('Due')
                    ->date('j M Y')
                    ->color(fn ($record): ?string => $record->status !== 'Paid' && $record->due_date?->isPast() ? 'danger' : null)
                    ->description(fn ($record): ?string => $record->status !== 'Paid' && $record->due_date?->isPast() ? 'Overdue' : null)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Issued')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable(),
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
