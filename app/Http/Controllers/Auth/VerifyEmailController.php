<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the user's email address as verified (works whether or not they are
     * currently signed in) and refresh directory listing eligibility for their businesses.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // Now that the owner's email is verified, re-evaluate directory listing for their businesses.
        $user->businessProfiles()->each(fn ($profile) => $profile->syncListing());

        if ($request->user() && (int) $request->user()->getKey() === (int) $user->getKey()) {
            Notification::make()
                ->title('Email verified!')
                ->body('Your Member Portal resources are now unlocked.')
                ->success()
                ->send();

            return redirect()->to('/dashboard?verified=1');
        }

        return redirect()->route('login')
            ->with('status', 'Email verified! Please sign in to access your unlocked Member Portal.');
    }
}
