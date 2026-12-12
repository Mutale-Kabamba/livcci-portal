<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use App\Models\BusinessProfile;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingMembersTable extends TableWidget
{
    protected static ?string $heading = 'Awaiting review';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                BusinessProfile::query()
                    ->where(fn ($q) => $q
                        ->whereIn('verification_status', [BusinessProfile::VERIFICATION_PENDING, BusinessProfile::VERIFICATION_RESUBMITTED])
                        ->orWhereHas('payments', fn ($p) => $p->where('status', 'pending_verification')))
                    ->withExists(['payments as has_pending_payment' => fn ($p) => $p->where('status', 'pending_verification')])
                    ->orderByRaw("CASE WHEN verification_status = 'resubmitted' THEN 0 ELSE 1 END")
                    ->latest('updated_at')
            )
            ->emptyStateHeading('Nothing awaiting review')
            ->emptyStateDescription('New registrations, resubmissions and proofs of payment appear here.')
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
                        TextColumn::make('verification_status')
                            ->badge()
                            ->grow(false)
                            ->formatStateUsing(fn (?string $state): string => BusinessProfile::VERIFICATIONS[$state] ?? 'Under review')
                            ->color(fn (?string $state): string => match ($state) {
                                BusinessProfile::VERIFICATION_APPROVED => 'success',
                                BusinessProfile::VERIFICATION_RESUBMITTED => 'info',
                                BusinessProfile::VERIFICATION_CHANGES => 'danger',
                                default => 'warning',
                            }),
                    ]),
                    Split::make([
                        TextColumn::make('industry_sector')
                            ->color('primary')
                            ->size('xs'),
                        TextColumn::make('payment_state')
                            ->badge()
                            ->grow(false)
                            ->getStateUsing(fn (BusinessProfile $record): string => $record->paymentApprovalState())
                            ->formatStateUsing(fn (string $state): string => BusinessProfile::PAYMENT_STATES[$state] ?? $state)
                            ->color(fn (string $state): string => match ($state) {
                                BusinessProfile::PAYMENT_PAID => 'success',
                                BusinessProfile::PAYMENT_PARTIAL => 'info',
                                BusinessProfile::PAYMENT_AWAITING => 'warning',
                                default => 'gray',
                            }),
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
                \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::approveDetails(),
                Action::make('reviewPayment')
                    ->label('Payment')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('warning')
                    ->visible(fn (BusinessProfile $record): bool => $record->hasPaymentAwaitingApproval())
                    ->url(fn (BusinessProfile $record): string => \App\Filament\Resources\BusinessPayments\BusinessPaymentResource::getUrl('index', [
                        'tableFilters' => ['status' => ['value' => 'pending_verification']],
                        'tableSearch' => $record->company_name,
                    ])),
                Action::make('view')
                    ->label('Review')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (BusinessProfile $record): string => BusinessProfileResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
