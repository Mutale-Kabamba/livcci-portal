<?php

namespace App\Services;

use App\Mail\OpportunityReviewedMail;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Admin review of member-submitted opportunities. Only approved posts are public. */
class OpportunityReviewService
{
    public function approve(Opportunity $opportunity, ?User $admin = null): void
    {
        $opportunity->update([
            'status' => Opportunity::STATUS_APPROVED,
            'rejection_reason' => null,
            'reviewed_by' => $admin?->id,
            'reviewed_at' => now(),
        ]);

        $this->notify($opportunity);
    }

    public function reject(Opportunity $opportunity, string $reason, ?User $admin = null): void
    {
        $opportunity->update([
            'status' => Opportunity::STATUS_REJECTED,
            'rejection_reason' => trim($reason),
            'reviewed_by' => $admin?->id,
            'reviewed_at' => now(),
        ]);

        $this->notify($opportunity);
    }

    private function notify(Opportunity $opportunity): void
    {
        $email = $opportunity->submitter?->email;

        // Admin-created posts have no member to tell.
        if (blank($email) || $opportunity->submitted_by === $opportunity->reviewed_by) {
            return;
        }

        try {
            Mail::to($email)->send(new OpportunityReviewedMail($opportunity->fresh()));
        } catch (\Throwable $e) {
            Log::warning('Failed to send opportunity review email', ['opportunity_id' => $opportunity->id, 'error' => $e->getMessage()]);
        }
    }
}
