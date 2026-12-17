<?php

namespace App\Services\Events;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventTicketType;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who may register for an event, and with which ticket types.
 * - Public events: anyone, no account needed (unless a ticket type is restricted).
 * - Members only: a signed-in user with an active member business (is_active: listed in the directory).
 * - Selected: an active member business that also passes the event's tier and paid-up rules.
 * Every check returns null when allowed, or the reason it isn't (shown to the visitor).
 */
class EventEligibility
{
    /** Paid-up = current year settled, or honorary for life. */
    public const PAID_UP_STANDINGS = [BusinessProfile::STANDING_GOOD, BusinessProfile::STANDING_HONORARY];

    public function eventReason(ChamberEvent $event, ?User $user, ?BusinessProfile $business = null): ?string
    {
        return match ($event->audience) {
            ChamberEvent::AUDIENCE_MEMBERS => $this->memberReason($user, $business),
            ChamberEvent::AUDIENCE_SELECTED => $this->selectedReason($event, $user, $business),
            default => null,
        };
    }

    public function typeReason(EventTicketType $type, ChamberEvent $event, ?User $user, ?BusinessProfile $business = null): ?string
    {
        if ($reason = $this->eventReason($event, $user, $business)) {
            return $reason;
        }

        $typeTiers = array_values(array_filter(array_map('intval', (array) $type->eligible_tier_ids)));
        if ($type->audience_restriction === EventTicketType::RESTRICT_TIERS || $typeTiers !== []) {
            if ($reason = $this->memberReason($user, $business)) {
                return $reason;
            }
            if ($typeTiers !== [] && ! in_array((int) $business->membership_tier_id, $typeTiers, true)) {
                return "The {$type->name} ticket is only available to eligible membership tiers.";
            }

            return null;
        }

        return match ($type->audience_restriction) {
            EventTicketType::RESTRICT_MEMBERS => $this->memberReason($user, $business),
            EventTicketType::RESTRICT_SELECTED => $this->selectedReason($event, $user, $business),
            default => null,
        };
    }

    /** Does this event (or one of its ticket types) need the buyer to sign in and pick a business? */
    public function needsBusiness(ChamberEvent $event, ?EventTicketType $type = null): bool
    {
        return $event->audience !== ChamberEvent::AUDIENCE_PUBLIC
            || ($type !== null && ($type->audience_restriction !== null || ! empty($type->eligible_tier_ids)));
    }

    /** The user's businesses that could book for this event (for the "booking for" picker). */
    public function eligibleBusinesses(ChamberEvent $event, ?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        return $user->businessProfiles()->where('is_active', true)->orderBy('company_name')->get();
    }

    private function memberReason(?User $user, ?BusinessProfile $business): ?string
    {
        if (! $user) {
            return 'Sign in with your member account to register.';
        }

        if (! $business) {
            return $this->eligibleBusinessCount($user) > 0
                ? 'Choose the member business you are booking for.'
                : 'Only active member businesses can register.';
        }

        if ($business->user_id !== $user->id) {
            return 'You can only book for your own business.';
        }

        if (! $business->is_active) {
            return 'Only active member businesses can register. ' . $business->company_name . ' is not active yet.';
        }

        return null;
    }

    private function selectedReason(ChamberEvent $event, ?User $user, ?BusinessProfile $business): ?string
    {
        if ($reason = $this->memberReason($user, $business)) {
            return $reason;
        }

        $tiers = array_filter(array_map('intval', (array) $event->eligible_tier_ids));
        if ($tiers !== [] && ! in_array((int) $business->membership_tier_id, $tiers, true)) {
            return 'This event is for selected membership tiers only.';
        }

        if ($event->require_good_standing && ! in_array($business->standing, self::PAID_UP_STANDINGS, true)) {
            return 'This event is for paid-up members only. Settle this year\'s subscription to register.';
        }

        return null;
    }

    private function eligibleBusinessCount(User $user): int
    {
        return $user->businessProfiles()->where('is_active', true)->count();
    }
}
