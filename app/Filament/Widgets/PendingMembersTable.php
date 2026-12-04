<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use App\Models\BusinessProfile;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingMembersTable extends TableWidget
{
    protected static ?string $heading = 'Recent Member Applications';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                BusinessProfile::query()
                    ->latest('created_at')
                    ->limit(10)
            )
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('company_name')
                            ->searchable()
                            ->weight('bold')
                            ->size('md'),
                        TextColumn::make('status')
                            ->badge()
                            ->grow(false)
                            ->color(fn (?string $state): string => match ($state) {
                                'approved' => 'success',
                                'pending' => 'warning',
                                'suspended', 'deactivated' => 'danger',
                                default => 'gray',
                            }),
                    ]),
                    Split::make([
                        TextColumn::make('industry_sector')
                            ->color('primary')
                            ->size('xs'),
                        TextColumn::make('member_type')
                            ->badge()
                            ->color('info')
                            ->grow(false),
                    ]),
                    Split::make([
                        TextColumn::make('annual_fee')
                            ->money('ZMW')
                            ->size('xs')
                            ->weight('semibold'),
                        TextColumn::make('created_at')
                            ->since()
                            ->size('xs')
                            ->color('gray'),
                    ]),
                ])->space(2),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (BusinessProfile $record): bool => $record->status !== 'approved')
                    ->requiresConfirmation()
                    ->action(function (BusinessProfile $record): void {
                        $record->update([
                            'status' => 'approved',
                            'is_active' => true,
                        ]);

                        Notification::make()
                            ->title("{$record->company_name} approved.")
                            ->success()
                            ->send();
                    }),
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (BusinessProfile $record): string => BusinessProfileResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
