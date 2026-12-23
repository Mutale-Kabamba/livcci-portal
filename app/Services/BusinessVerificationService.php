<?php

namespace App\Services;

use App\Mail\BusinessVerificationMail;
use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Level 1 approval: the Secretariat checks a business's details and documents.
 * Approval requires all required documents to be uploaded — not even an admin can approve
 * while required documents are missing. Approval alone does not list the business;
 * payment approval is also required (BusinessProfile::syncListing).
 */
class BusinessVerificationService
{
    public function approve(BusinessProfile $profile, ?User $admin = null): BusinessProfile
    {
        $missing = $profile->missingDocuments();
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'documents' => 'Cannot approve business listing while required documents are missing: ' . implode(', ', $missing) . '.',
            ]);
        }

        $profile->forceFill([
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'verification_feedback' => null,
            'verification_issues' => null,
            'verified_at' => now(),
            'verified_by' => $admin?->id ?? auth()->id(),
        ])->save();

        $profile->syncListing();
        $this->notify($profile, BusinessVerificationMail::APPROVED);

        return $profile->fresh();
    }

    public function requestChanges(BusinessProfile $profile, array $issues, string $feedback, ?User $admin = null): BusinessProfile
    {
        $profile->forceFill([
            'verification_status' => BusinessProfile::VERIFICATION_CHANGES,
            'verification_feedback' => trim($feedback),
            'verification_issues' => array_values(array_intersect($issues, array_keys(BusinessProfile::VERIFICATION_ISSUES))),
            'verified_at' => now(),
            'verified_by' => $admin?->id ?? auth()->id(),
        ])->save();

        $profile->syncListing(); // unlists if it was listed
        $this->notify($profile, BusinessVerificationMail::CHANGES);

        return $profile->fresh();
    }

    /** Member has made the requested changes. */
    public function resubmit(BusinessProfile $profile): BusinessProfile
    {
        $profile->forceFill([
            'verification_status' => BusinessProfile::VERIFICATION_RESUBMITTED,
            'resubmitted_at' => now(),
        ])->save();

        return $profile->fresh();
    }

    private function notify(BusinessProfile $profile, string $kind): void
    {
        if (blank($profile->contact_email)) {
            return;
        }

        try {
            Mail::to($profile->contact_email)->send(new BusinessVerificationMail($profile->fresh(), $kind));
        } catch (\Throwable $e) {
            Log::warning('Failed to send verification email', ['profile_id' => $profile->id, 'error' => $e->getMessage()]);
        }
    }
}
