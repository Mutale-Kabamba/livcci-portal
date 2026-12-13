<?php

namespace App\Filament\Resources\Opportunities\Tables;

use App\Models\Opportunity;
use App\Services\OpportunityReviewService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class OpportunitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->weight('semibold')
                    ->description(fn (Opportunity $r): string => $r->organisation)
                    ->searchable(['title', 'organisation'])
                    ->wrap(),
                TextColumn::make('type')
                    ->formatStateUsing(fn (Opportunity $r): string => $r->type_label)
                    ->badge()
                    ->color('info'),
                TextColumn::make('status')
                    ->formatStateUsing(fn (Opportunity $r): string => $r->status_label)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Opportunity::STATUS_APPROVED => 'success',
                        Opportunity::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->description(fn (Opportunity $r): ?string => $r->status === Opportunity::STATUS_REJECTED ? Str::limit((string) $r->rejection_reason, 60) : null),
                TextColumn::make('deadline')
                    ->label('Closes')
                    ->date('j M Y')
                    ->placeholder('Open')
                    ->color(fn (Opportunity $r): ?string => $r->deadline?->isPast() ? 'gray' : null)
                    ->sortable(),
                TextColumn::make('submitter.name')
                    ->label('Submitted by')
                    ->description(fn (Opportunity $r): string => $r->created_at->format('j M Y'))
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Opportunity::STATUSES),
                SelectFilter::make('type')->options(Opportunity::TYPES),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Opportunity $r): bool => $r->status !== Opportunity::STATUS_APPROVED)
                    ->requiresConfirmation()
                    ->modalDescription('The post goes live on the public Opportunities page and the member is emailed.')
                    ->action(function (Opportunity $record): void {
                        app(OpportunityReviewService::class)->approve($record, auth()->user());
                        Notification::make()->title('Opportunity approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Opportunity $r): bool => $r->status !== Opportunity::STATUS_REJECTED)
                    ->schema([
                        Textarea::make('reason')
                            ->label('Reason (sent to the member)')
                            ->required()
                            ->rows(4),
                    ])
                    ->action(function (Opportunity $record, array $data): void {
                        app(OpportunityReviewService::class)->reject($record, $data['reason'], auth()->user());
                        Notification::make()->title('Opportunity rejected')->success()->send();
                    }),
                Action::make('view_public')
                    ->label('View')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Opportunity $r): bool => $r->isPublished())
                    ->url(fn (Opportunity $r): string => route('opportunities.show', $r->slug), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
