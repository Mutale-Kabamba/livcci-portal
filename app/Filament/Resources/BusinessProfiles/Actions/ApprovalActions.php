<?php

namespace App\Filament\Resources\BusinessProfiles\Actions;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Services\BusinessVerificationService;
use App\Services\DocumentVerification\DocumentVerifier;
use App\Services\MembershipStandingService;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Level 1 (business details) and Level 2 (pending payment) approval actions,
 * shared by the Business Profiles table, view page, and Approvals card.
 */
class ApprovalActions
{
    public static function canReview(): bool
    {
        return Gate::allows('manage_members');
    }

    public static function canApprovePayment(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function pendingPayment(BusinessProfile $record): ?BusinessPayment
    {
        return $record->payments()
            ->where('status', 'pending_verification')
            ->latest('id')
            ->first();
    }

    public static function sendVerificationReminder(): Action
    {
        return Action::make('sendVerificationReminder')
            ->label('Send verification reminder')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('warning')
            ->visible(fn (BusinessProfile $record): bool => self::canReview() && ! $record->hasVerifiedOwnerEmail())
            ->requiresConfirmation()
            ->modalHeading('Send email verification reminder')
            ->modalDescription(fn (BusinessProfile $record): string => 'Send a verification reminder email to ' . ($record->user?->email ?? 'this member') . ' so they can confirm their account and unlock their portal & directory listing.')
            ->modalSubmitActionLabel('Send reminder')
            ->action(function (BusinessProfile $record): void {
                $owner = $record->user;

                if (! $owner) {
                    Notification::make()
                        ->title('No account linked')
                        ->body('This business profile is not linked to a member account.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($owner->hasVerifiedEmail()) {
                    $record->syncListing();

                    Notification::make()
                        ->title('Already verified')
                        ->body("{$owner->email} is already verified.")
                        ->info()
                        ->send();

                    return;
                }

                try {
                    $owner->sendEmailVerificationReminder();

                    Notification::make()
                        ->title('Verification reminder sent')
                        ->body("A verification reminder email was sent to {$owner->email}.")
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Could not send reminder')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function approveDetails(): Action
    {
        return Action::make('approveDetails')
            ->label('Approve details')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (BusinessProfile $record): bool => self::canReview() && ! $record->isEntityApproved())
            ->disabled(fn (BusinessProfile $record): bool => ! $record->hasAllRequiredDocuments())
            ->tooltip(function (BusinessProfile $record): ?string {
                $missing = $record->missingDocuments();

                return $missing === []
                    ? null
                    : 'Cannot approve: missing required document(s): ' . implode(', ', $missing);
            })
            ->requiresConfirmation()
            ->modalHeading('Approve business details')
            ->modalDescription(fn (BusinessProfile $record): string => $record->isPaymentApproved()
                ? 'Details and documents are in order. Payment is already approved, so the business will be listed in the directory.'
                : 'Details and documents are in order. The business will be listed once its payment is approved (at least 50% of the fee).')
            ->modalSubmitActionLabel('Approve details')
            ->action(function (BusinessProfile $record, BusinessVerificationService $service): void {
                try {
                    $record = $service->approve($record, auth()->user());
                } catch (ValidationException $e) {
                    Notification::make()
                        ->title('Cannot approve — missing required documents')
                        ->body(collect($e->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Details approved')
                    ->body($record->isListed() ? "{$record->company_name} is now listed." : 'Not listed yet: ' . implode('; ', $record->listingBlockers()))
                    ->success()
                    ->send();
            });
    }

    public static function requestChanges(): Action
    {
        return Action::make('requestChanges')
            ->label('Request changes')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (): bool => self::canReview())
            ->modalHeading('Request changes')
            ->modalDescription('The member is emailed your notes, sees them in the portal, and resubmits. A listed business is removed from the directory until approved again.')
            ->modalSubmitActionLabel('Send to member')
            ->fillForm(fn (BusinessProfile $record): array => [
                'issues' => $record->verification_issues ?? [],
                'feedback' => $record->verification_feedback,
            ])
            ->schema([
                CheckboxList::make('issues')
                    ->label('What needs attention?')
                    ->options(BusinessProfile::VERIFICATION_ISSUES)
                    ->columns(2)
                    ->required(),
                Textarea::make('feedback')
                    ->label('Guidance for the member')
                    ->placeholder('e.g. The TPIN certificate is unreadable. Please upload a clear scan. The PACRA number does not match the certificate.')
                    ->rows(5)
                    ->required()
                    ->maxLength(2000),
            ])
            ->action(function (BusinessProfile $record, array $data, BusinessVerificationService $service): void {
                $service->requestChanges($record, $data['issues'] ?? [], (string) $data['feedback'], auth()->user());

                Notification::make()->title('Changes requested. The member has been notified.')->warning()->send();
            });
    }

    public static function viewPop(): Action
    {
        return Action::make('viewPendingPop')
            ->label('View POP')
            ->icon(Heroicon::OutlinedPaperClip)
            ->color('gray')
            ->visible(function (BusinessProfile $record): bool {
                $payment = self::pendingPayment($record);

                return self::canApprovePayment() && $payment && ! blank($payment->proof_of_payment_path);
            })
            ->url(fn (BusinessProfile $record): string => (string) \App\Support\PrivateFiles::url(self::pendingPayment($record)?->proof_of_payment_path))
            ->openUrlInNewTab();
    }

    public static function approvePayment(): Action
    {
        return Action::make('approvePayment')
            ->label('Approve payment')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (BusinessProfile $record): bool => self::canApprovePayment() && self::pendingPayment($record) !== null)
            ->requiresConfirmation()
            ->modalHeading('Approve pending payment')
            ->modalDescription(function (BusinessProfile $record): string {
                $payment = self::pendingPayment($record);
                if (! $payment) {
                    return 'No pending payment found.';
                }

                return 'Confirm ZMW ' . number_format((float) $payment->amount, 2)
                    . ' from ' . $record->company_name
                    . ' (ref ' . ($payment->reference ?: '—') . ') has been received. A receipt will be issued and the balance updated.';
            })
            ->modalSubmitActionLabel('Approve payment')
            ->action(function (BusinessProfile $record, PaymentSettlementService $settlement): void {
                $payment = self::pendingPayment($record);
                if (! $payment) {
                    Notification::make()->title('No pending payment found.')->warning()->send();

                    return;
                }

                $settlement->settleVerifiedPayment(
                    payment: $payment,
                    autoApprove: true,
                    verifiedBy: auth()->id(),
                );

                $record->refresh();

                Notification::make()
                    ->title('Payment approved and receipt issued.')
                    ->body($record->isListed() ? "{$record->company_name} is now listed." : 'Not listed yet: ' . implode('; ', $record->listingBlockers()))
                    ->success()
                    ->send();
            });
    }

    public static function rejectPayment(): Action
    {
        return Action::make('rejectPayment')
            ->label('Reject payment')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (BusinessProfile $record): bool => self::canApprovePayment() && self::pendingPayment($record) !== null)
            ->schema([
                Textarea::make('reason')
                    ->label('Reason (sent to the member)')
                    ->placeholder('e.g. The deposit slip is unreadable, or the amount does not match our bank statement.')
                    ->required()
                    ->rows(2),
            ])
            ->action(function (BusinessProfile $record, array $data, PaymentSettlementService $settlement): void {
                $payment = self::pendingPayment($record);
                if (! $payment) {
                    Notification::make()->title('No pending payment found.')->warning()->send();

                    return;
                }

                $settlement->rejectPayment($payment, (string) $data['reason'], auth()->id());

                Notification::make()
                    ->title('Payment rejected. The member has been emailed the reason.')
                    ->warning()
                    ->send();
            });
    }

    public static function reinstateMember(): Action
    {
        return Action::make('reinstateMember')
            ->label('Reinstate')
            ->icon(Heroicon::OutlinedArrowUturnUp)
            ->color('success')
            ->visible(fn (BusinessProfile $record): bool => self::canApprovePayment() && $record->standing === BusinessProfile::STANDING_TERMINATED)
            ->requiresConfirmation()
            ->modalHeading('Reinstate terminated member')
            ->modalDescription(fn (BusinessProfile $record): string => $record->balance > 0
                ? "{$record->company_name} still has an outstanding balance of ZMW " . number_format($record->balance, 2) . ". Reinstating will lift termination (voting remains suspended until arrears are cleared)."
                : "{$record->company_name} has cleared its balance. Reinstating will restore Good Standing and re-list the business if details are approved.")
            ->modalSubmitActionLabel('Reinstate member')
            ->action(function (BusinessProfile $record, MembershipStandingService $standing): void {
                $record = $standing->reinstate($record);

                Notification::make()
                    ->title('Member reinstated')
                    ->body($record->isListed() ? "{$record->company_name} is back in Good Standing and listed." : "Standing: {$record->standing_label}.")
                    ->success()
                    ->send();
            });
    }

    public static function recheckDocuments(): Action
    {
        return Action::make('recheckDocuments')
            ->label('Re-check docs')
            ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
            ->color('gray')
            ->visible(fn (BusinessProfile $record): bool => self::canReview() && $record->documents()->exists())
            ->action(function (BusinessProfile $record, DocumentVerifier $verifier): void {
                $docs = $record->documents()->get();
                $issues = 0;

                foreach ($docs as $doc) {
                    $checked = $verifier->verifyDocument($doc, $record);
                    if (in_array($checked->check_status, ['warning', 'failed'], true)) {
                        $issues++;
                    }
                }

                Notification::make()
                    ->title("Checked {$docs->count()} document(s)")
                    ->body($issues > 0 ? "{$issues} document(s) flagged for review." : 'No automated issues found.')
                    ->{$issues > 0 ? 'warning' : 'success'}()
                    ->send();
            });
    }
}
