<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use App\Models\BusinessProfile;
use App\Models\MembershipSubscription;
use App\Services\MembershipStandingService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;

/**
 * Constitution 7.7.2: members suspended for arrears are referred to the Membership Committee;
 * terminated members past the 90-day reinstatement window may be removed on the Board's instruction.
 */
class MembershipArrearsTable extends TableWidget
{
    protected static ?string $heading = 'Arrears for Membership Committee review';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return Gate::allows('manage_finance');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MembershipStandingService::arrearsQuery()->with('subscriptions'))
            ->defaultSort('suspended_at')
            ->emptyStateHeading('No members in arrears')
            ->emptyStateDescription('Suspended and terminated members appear here for review.')
            ->columns([
                TextColumn::make('company_name')->searchable()->weight('bold'),
                TextColumn::make('standing')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => BusinessProfile::STANDINGS[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === BusinessProfile::STANDING_TERMINATED ? 'danger' : 'warning'),
                TextColumn::make('outstanding')
                    ->label('Outstanding')
                    ->money('ZMW')
                    ->getStateUsing(fn (BusinessProfile $record): float => (float) $record->subscriptions
                        ->sum(fn (MembershipSubscription $s) => $s->outstanding)),
                TextColumn::make('default_notice_at')->label('Notice sent')->date()->placeholder('—'),
                TextColumn::make('reinstatement_deadline')
                    ->label('Reinstate by')
                    ->date()
                    ->placeholder('—')
                    ->description(fn (BusinessProfile $record): ?string => $record->reinstatement_deadline?->isPast()
                        ? 'Eligible for removal (Board decision)'
                        : null)
                    ->color(fn (BusinessProfile $record): ?string => $record->reinstatement_deadline?->isPast() ? 'danger' : null),
                TextColumn::make('contact_email')->label('Contact')->toggleable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (BusinessProfile $record): string => BusinessProfileResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
