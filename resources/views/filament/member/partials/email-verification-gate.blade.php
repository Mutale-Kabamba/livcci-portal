@php
    $user = auth()->user();
    $needsVerification = $user && method_exists($user, 'needsEmailVerification') && $user->needsEmailVerification();
    $justVerified = $user && $user->hasVerifiedEmail() && request()->boolean('verified');
    $onProfilePage = request()->routeIs('filament.member.auth.profile');
@endphp

@if ($needsVerification)
    <style>
        /* Gray out & lock all Member Portal sidebar items (except active Dashboard/Profile) while email is unverified */
        .fi-sidebar-nav .fi-sidebar-item:not(.fi-active) {
            opacity: 0.42 !important;
            filter: grayscale(0.75);
            pointer-events: none !important;
            cursor: not-allowed !important;
            user-select: none;
        }
        .fi-sidebar-nav .fi-sidebar-item:not(.fi-active) a::after {
            content: '🔒';
            margin-left: auto;
            font-size: 0.72rem;
            opacity: 0.75;
        }
        @unless ($onProfilePage)
            /* Gray out & disable dashboard widgets below the verification banner until email is verified */
            .fi-page-content .fi-wi,
            .fi-page-content .fi-wi * {
                pointer-events: none !important;
                user-select: none;
            }
            .fi-page-content .fi-wi {
                opacity: 0.45;
                filter: grayscale(0.65);
                transition: opacity 0.2s ease;
            }
        @endunless
    </style>

    <div role="alert" style="margin-bottom: 1.25rem; border-radius: 1rem; border: 1px solid #f59e0b; background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); padding: 1.25rem 1.5rem; box-shadow: 0 4px 14px rgba(180, 83, 9, 0.08);">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
            <div style="max-width: 44rem;">
                <p style="margin: 0; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.1em; text-transform: uppercase; color: #b45309;">
                    Email Verification Required
                </p>
                <h2 style="margin: 0.25rem 0 0 0; font-size: 1.05rem; font-weight: 700; color: #78350f;">
                    Verify your email to unlock your Member Portal
                </h2>
                <p style="margin: 0.35rem 0 0 0; font-size: 0.875rem; line-height: 1.55; color: #92400e;">
                    Your membership application has been received, but all portal resources and your public directory listing remain locked until you confirm
                    <strong>{{ $user->email }}</strong>. Check your inbox (and spam folder) for the verification link.
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p style="margin: 0.5rem 0 0 0; font-size: 0.825rem; font-weight: 700; color: #047857;">
                        ✓ A fresh verification link has been sent to {{ $user->email }}.
                    </p>
                @endif
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
                <form method="POST" action="{{ route('verification.send') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" style="display: inline-flex; align-items: center; gap: 0.45rem; border-radius: 9999px; background-color: #1D2A68; color: #ffffff; font-size: 0.825rem; font-weight: 700; padding: 0.6rem 1.2rem; border: none; cursor: pointer;">
                        Resend Verification Email
                    </button>
                </form>

                @unless ($onProfilePage)
                    <a href="{{ route('filament.member.auth.profile') }}" style="display: inline-flex; align-items: center; border-radius: 9999px; background-color: #ffffff; color: #78350f; border: 1px solid #d97706; font-size: 0.825rem; font-weight: 600; padding: 0.55rem 1.1rem; text-decoration: none;">
                        Change Email
                    </a>
                @endunless
            </div>
        </div>
    </div>
@elseif ($justVerified)
    <div role="status" style="margin-bottom: 1.25rem; border-radius: 1rem; border: 1px solid #10b981; background: #ecfdf5; padding: 1rem 1.25rem;">
        <p style="margin: 0; font-size: 0.9rem; font-weight: 700; color: #065f46;">
            ✓ Email verified! All Member Portal resources are now unlocked.
        </p>
    </div>
@endif
