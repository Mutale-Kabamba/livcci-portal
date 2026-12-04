<?php

namespace App\Filament\Resources\BusinessPayments\Tables;

use App\Models\BusinessPayment;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class BusinessPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('profile.company_name')
                    ->label('Business')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('amount')
                    ->money('ZMW')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color('info'),
                TextColumn::make('gateway')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'lenco' ? 'primary' : 'gray'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'verified' => 'success',
                        'pending_verification' => 'warning',
                        'rejected', 'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('reference')
                    ->searchable(),
                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending_verification' => 'Pending Verification',
                        'verified' => 'Verified',
                        'initiated' => 'Initiated',
                        'failed' => 'Failed',
                        'rejected' => 'Rejected',
                    ]),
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
                    ->url(fn (BusinessPayment $record): string => Storage::disk('public')->url($record->proof_of_payment_path))
                    ->openUrlInNewTab(),

                Action::make('verify')
                    ->label('Verify & Issue Receipt')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (BusinessPayment $record): bool => $record->status === 'pending_verification')
                    ->requiresConfirmation()
                    ->action(function (BusinessPayment $record, PaymentSettlementService $settlement): void {
                        $settlement->settleVerifiedPayment(
                            payment: $record,
                            autoApprove: true,
                            verifiedBy: auth()->id(),
                        );

                        Notification::make()
                            ->title('Payment verified, Receipt PDF generated, and membership updated.')
                            ->success()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (BusinessPayment $record): bool => $record->status === 'pending_verification')
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (BusinessPayment $record, array $data, PaymentSettlementService $settlement): void {
                        $settlement->rejectPayment($record, (string) $data['reason'], auth()->id());

                        Notification::make()
                            ->title('Payment rejected and invoice reverted to Unpaid.')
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
