<?php

namespace App\Filament\Resources\BusinessProfiles\Actions;

use App\Models\BusinessProfile;
use App\Services\BusinessVerificationService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Level 1 approval actions (business details & documents), shared by the table and the view page.
 */
class ApprovalActions
{
    public static function canReview(): bool
    {
        return Gate::allows('manage_members');
    }

    public static function approveDetails(): Action
    {
        return Action::make('approveDetails')
            ->label('Approve details')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (BusinessProfile $record): bool => self::canReview() && ! $record->isEntityApproved())
            ->requiresConfirmation()
            ->modalHeading('Approve business details')
            ->modalDescription(fn (BusinessProfile $record): string => $record->isPaymentApproved()
                ? 'Details and documents are in order. Payment is already approved, so the business will be listed in the directory.'
                : 'Details and documents are in order. The business will be listed once its payment is approved (at least 50% of the fee).')
            ->modalSubmitActionLabel('Approve details')
            ->action(function (BusinessProfile $record, BusinessVerificationService $service): void {
                $record = $service->approve($record, auth()->user());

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
}
