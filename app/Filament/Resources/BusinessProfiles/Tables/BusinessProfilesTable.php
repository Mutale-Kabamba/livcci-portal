<?php

namespace App\Filament\Resources\BusinessProfiles\Tables;

use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Services\MembershipStandingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Support\Facades\Gate;
use Filament\Tables\Table;

class BusinessProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriptions', 'membershipTier'])->withExists(['payments as has_pending_payment' => fn ($q) => $q->where('status', 'pending_verification')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('logo_url')
                    ->label('')
                    ->circular()
                    ->imageSize(36)
                    ->defaultImageUrl(fn (BusinessProfile $record): string => \App\Support\Initials::avatar($record->company_name)),
                TextColumn::make('company_name')
                    ->label('Business')
                    ->weight('semibold')
                    ->description(fn (BusinessProfile $record): string => trim(($record->membershipTier?->name ?? $record->member_category ?? '') . ' · ' . ($record->industry_sector ?? ''), ' ·'))
                    ->searchable(['company_name', 'tpin', 'contact_email', 'membership_id'])
                    ->sortable(),
                TextColumn::make('standing')
                    ->label('Standing')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => BusinessProfile::STANDINGS[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY => 'success',
                        BusinessProfile::STANDING_VOTING_SUSPENDED, BusinessProfile::STANDING_PENDING => 'warning',
                        BusinessProfile::STANDING_SUSPENDED, BusinessProfile::STANDING_TERMINATED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('verification_status')
                    ->label('Details')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => BusinessProfile::VERIFICATIONS[$state] ?? 'Under review')
                    ->color(fn (?string $state): string => match ($state) {
                        BusinessProfile::VERIFICATION_APPROVED => 'success',
                        BusinessProfile::VERIFICATION_CHANGES => 'danger',
                        BusinessProfile::VERIFICATION_RESUBMITTED => 'info',
                        default => 'warning',
                    })
                    ->icon(fn (?string $state) => $state === BusinessProfile::VERIFICATION_APPROVED ? Heroicon::OutlinedCheckBadge : null)
                    ->sortable(),
                TextColumn::make('payment_state')
                    ->label('Payment')
                    ->badge()
                    ->getStateUsing(fn (BusinessProfile $record): string => $record->paymentApprovalState())
                    ->formatStateUsing(fn (string $state): string => BusinessProfile::PAYMENT_STATES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        BusinessProfile::PAYMENT_PAID => 'success',
                        BusinessProfile::PAYMENT_PARTIAL => 'info',
                        BusinessProfile::PAYMENT_AWAITING => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('total_paid')
                    ->label('Paid / Balance')
                    ->money('ZMW')
                    ->description(fn (BusinessProfile $record): string => $record->balance > 0
                        ? 'Balance ZMW ' . number_format($record->balance, 2)
                        : 'Fully paid')
                    ->sortable(),
                TextColumn::make('balance_due_date')
                    ->label('Balance due')
                    ->getStateUsing(fn (BusinessProfile $record) => $record->balance_due_date)
                    ->date('j M Y')
                    ->placeholder('—')
                    ->color(fn (BusinessProfile $record): ?string => $record->balance_due_date?->isPast() ? 'danger' : null)
                    ->toggleable(),
                TextColumn::make('renewal_date')
                    ->label('Renewal')
                    ->getStateUsing(fn (BusinessProfile $record) => $record->renewal_date)
                    ->date('j M Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('can_vote')
                    ->label('Vote')
                    ->tooltip('Constitution 9.1: good standing and 2 consecutive paid years')
                    ->boolean()
                    ->alignCenter()
                    ->getStateUsing(fn (BusinessProfile $record): bool => $record->canVote()),
                IconColumn::make('can_contest_board')
                    ->label('Board')
                    ->tooltip('Constitution 10.1.4: good standing and 3 consecutive paid years')
                    ->boolean()
                    ->alignCenter()
                    ->getStateUsing(fn (BusinessProfile $record): bool => $record->canContestBoard()),
                TextColumn::make('subscription_expiry')
                    ->label('Paid up to')
                    ->date('j M Y')
                    ->placeholder('Not paid')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Listed')
                    ->tooltip(fn (BusinessProfile $record): string => $record->is_active
                        ? 'Listed in the member directory'
                        : 'Not listed: ' . implode('; ', $record->listingBlockers()))
                    ->boolean()
                    ->alignCenter(),

                // Optional detail columns, hidden by default
                TextColumn::make('membership_id')->label('Member no.')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('member_type')->label('Type')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tpin')->label('TPIN')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pacra_reg_no')->label('PACRA no.')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('contact_email')->label('Email')->icon(Heroicon::OutlinedEnvelope)->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label('Phone')->icon(Heroicon::OutlinedPhone)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('owner_director_name')->label('Owner / Director')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('number_of_employees')->label('Employees')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment_plan_until')->label('Payment plan to')->date('j M Y')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_payment_date')->label('Last payment')->date('j M Y')->placeholder('—')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Registered')->date('j M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('standing')->options(BusinessProfile::STANDINGS),
                SelectFilter::make('verification_status')->label('Details')->options(BusinessProfile::VERIFICATIONS),
                \Filament\Tables\Filters\TernaryFilter::make('is_active')->label('Listed'),
                SelectFilter::make('status')->label('Manual hold')->options([
                    'suspended' => 'Suspended',
                    'deactivated' => 'Deactivated',
                ]),
                SelectFilter::make('membership_tier_id')->label('Category')->relationship('membershipTier', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::approveDetails()->iconButton()->tooltip('Approve details'),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::reinstateMember(),
                    \App\Filament\Resources\BusinessProfiles\Actions\ApprovalActions::requestChanges(),
                    Action::make('approvePaymentPlan')
                        ->label('Approve payment plan')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('info')
                        ->modalDescription('Constitution 7.7.2: a Board-approved payment plan of up to 12 months prevents suspension while the member complies.')
                        ->schema([
                            DatePicker::make('payment_plan_until')
                                ->label('Plan ends on')
                                ->required()
                                ->minDate(now()->addDay())
                                ->maxDate(now()->addMonths(12)),
                        ])
                        ->fillForm(fn (BusinessProfile $record): array => ['payment_plan_until' => $record->payment_plan_until])
                        ->visible(fn (BusinessProfile $record): bool => Gate::allows('manage_finance') && ! $record->isHonorary())
                        ->action(function (BusinessProfile $record, array $data): void {
                            $record->forceFill([
                                'payment_plan_until' => $data['payment_plan_until'],
                                'payment_plan_approved_by' => auth()->id(),
                            ])->save();
                            app(MembershipStandingService::class)->refresh($record);

                            Notification::make()->title('Payment plan approved')->success()->send();
                        }),
                    Action::make('endPaymentPlan')
                        ->label('End payment plan')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->visible(fn (BusinessProfile $record): bool => Gate::allows('manage_finance') && $record->payment_plan_until !== null)
                        ->action(function (BusinessProfile $record): void {
                            $record->forceFill(['payment_plan_until' => null, 'payment_plan_approved_by' => null])->save();
                            app(MembershipStandingService::class)->refresh($record);
                        }),
                    Action::make('grantHonorary')
                        ->label('Grant honorary membership')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Constitution 7.1.3: conferred at a General Meeting on the Board\'s recommendation. Honorary members pay no subscription and have no vote (9.1.2).')
                        ->visible(fn (BusinessProfile $record): bool => Gate::allows('manage_finance') && ! $record->isHonorary())
                        ->action(function (BusinessProfile $record): void {
                            $tier = MembershipTier::where('class', MembershipTier::CLASS_HONORARY)->first();
                            $record->forceFill([
                                'membership_class' => MembershipTier::CLASS_HONORARY,
                                'membership_tier_id' => $tier?->id ?? $record->membership_tier_id,
                                'standing' => BusinessProfile::STANDING_HONORARY,
                                'payment_plan_until' => null,
                            ])->save();
                            app(MembershipStandingService::class)->refresh($record);

                            Notification::make()->title("{$record->company_name} is now an honorary member")->success()->send();
                        }),
                    Action::make('reevaluateStanding')
                        ->label('Re-evaluate standing')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->visible(fn (): bool => Gate::allows('manage_finance'))
                        ->action(function (BusinessProfile $record): void {
                            $record = app(MembershipStandingService::class)->refresh($record);
                            Notification::make()->title('Standing: '.$record->standing_label)->success()->send();
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
