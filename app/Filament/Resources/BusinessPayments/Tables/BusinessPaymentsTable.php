<?php

namespace App\Filament\Resources\BusinessPayments\Tables;

use App\Models\BusinessPayment;
use App\Services\LencoReconciliationService;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class BusinessPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['profile', 'invoice']))
            ->columns([
                TextColumn::make('profile.company_name')
                    ->label('Business')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (BusinessPayment $record): ?string => $record->invoice?->invoice_number),
                TextColumn::make('amount')
                    ->money('ZMW')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color('info'),
                TextColumn::make('gateway')
                    ->label('Channel')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'lenco' ? 'Online' : 'Manual')
                    ->color(fn (?string $state): string => $state === 'lenco' ? 'primary' : 'gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => BusinessPayment::STATUSES[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => BusinessPayment::STATUS_COLORS[$state] ?? 'gray')
                    ->tooltip(fn (BusinessPayment $record): ?string => match ($record->status) {
                        'initiated' => 'Checkout started. Confirmed automatically every 10 minutes, or press "Check with Lenco".',
                        'failed' => 'The online checkout was not completed.',
                        'rejected' => $record->rejection_reason,
                        default => null,
                    }),
                TextColumn::make('reference')
                    ->description(fn (BusinessPayment $record): ?string => $record->status === 'verified' ? $record->receipt_number : null)
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->size('xs')
                    ->placeholder('—'),
                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(BusinessPayment::STATUSES),
                Filter::make('hide_incomplete')
                    ->label('Hide checkouts that were not completed')
                    ->toggle()
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('status', '!=', 'failed')),
                SelectFilter::make('gateway')
                    ->options([
                        'lenco' => 'Lenco Online',
                        'manual' => 'Manual / POP',
                    ]),
            ])
            ->recordActions([
                Action::make('viewPop')
                    ->label('View POP')
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->color('gray')
                    ->visible(fn (BusinessPayment $record): bool => ! blank($record->proof_of_payment_path))
                    ->url(fn (BusinessPayment $record): string => (string) \App\Support\PrivateFiles::url($record->proof_of_payment_path))
                    ->openUrlInNewTab(),

                Action::make('verify')
                    ->label('Approve payment')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (BusinessPayment $record): bool => $record->status === 'pending_verification')
                    ->requiresConfirmation()
                    ->modalHeading('Approve payment')
                    ->modalDescription(fn (BusinessPayment $record): string => 'Confirm ZMW ' . number_format((float) $record->amount, 2)
                        . ' from ' . ($record->profile?->company_name ?? 'this business')
                        . ' (ref ' . ($record->reference ?: '—') . ') has been received. A receipt is issued and the balance updated. '
                        . 'The business is listed only if its details are also approved.')
                    ->modalSubmitActionLabel('Approve payment')
                    ->action(function (BusinessPayment $record, PaymentSettlementService $settlement): void {
                        $settlement->settleVerifiedPayment(
                            payment: $record,
                            autoApprove: true,
                            verifiedBy: auth()->id(),
                        );

                        Notification::make()
                            ->title('Payment approved and receipt issued.')
                            ->success()
                            ->send();
                    }),

                Action::make('checkLenco')
                    ->label('Check with Lenco')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('primary')
                    ->visible(fn (BusinessPayment $record): bool => $record->gateway === 'lenco' && in_array($record->status, ['initiated', 'failed'], true))
                    ->action(function (BusinessPayment $record, LencoReconciliationService $reconciler): void {
                        $outcome = $reconciler->confirm($record);

                        Notification::make()
                            ->title($outcome['ok'] ? 'Payment confirmed' : 'Not confirmed by Lenco')
                            ->body($outcome['message'])
                            ->{$outcome['ok'] ? 'success' : 'warning'}()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (BusinessPayment $record): bool => $record->status === 'pending_verification')
                    ->schema([
                        Textarea::make('reason')
                            ->label('Reason (sent to the member)')
                            ->placeholder('e.g. The deposit slip is unreadable, or the amount does not match our bank statement.')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (BusinessPayment $record, array $data, PaymentSettlementService $settlement): void {
                        $settlement->rejectPayment($record, (string) $data['reason'], auth()->id());

                        Notification::make()
                            ->title('Payment rejected. The member has been emailed the reason.')
                            ->warning()
                            ->send();
                    }),

                Action::make('receipt')
                    ->label('Receipt PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->visible(fn (BusinessPayment $record): bool => $record->status === 'verified' && ! blank($record->receipt_pdf_path))
                    ->url(fn (BusinessPayment $record): string => route('profile.business.receipt.download', $record))
                    ->openUrlInNewTab(),

                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Delete unapproved')
                        ->modalDescription('Approved payments are part of the accounts and are skipped.')
                        ->using(fn (\Illuminate\Support\Collection $records) => $records->reject(fn (BusinessPayment $r): bool => $r->isLocked())->each->delete()),
                ]),
            ]);
    }
}
