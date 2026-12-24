@php
    $user = auth()->user();
    $needsVerification = $user && method_exists($user, 'needsEmailVerification') && $user->needsEmailVerification();
    $onProfilePage = request()->routeIs('filament.member.auth.profile');
    $linkSent = session('status') === 'verification-link-sent';
@endphp

@if ($needsVerification)
    <style>
        .liv-verify { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; margin-bottom: 1.25rem; padding: .7rem 1rem; border: 1px solid #fde68a; border-radius: .75rem; background: #fffbeb; font-size: .85rem; line-height: 1.45; color: #78350f; }
        .liv-verify__msg { flex: 1 1 18rem; margin: 0; }
        .liv-verify__msg strong { font-weight: 600; }
        .liv-verify__actions { display: flex; align-items: center; gap: 1rem; }
        .liv-verify__actions form { margin: 0; }
        .liv-verify__link { padding: 0; border: 0; background: none; font: inherit; font-weight: 600; color: #1D2A68; text-decoration: underline; text-underline-offset: 3px; text-decoration-color: rgba(29, 42, 104, .3); cursor: pointer; }
        .liv-verify__link:hover { text-decoration-color: currentColor; }
        .liv-verify__link--muted { font-weight: 500; color: #92400e; text-decoration-color: rgba(146, 64, 14, .3); }
        .dark .liv-verify { border-color: rgba(245, 158, 11, .25); background: rgba(245, 158, 11, .08); color: #fcd34d; }
        .dark .liv-verify__link { color: #c7d2fe; text-decoration-color: rgba(199, 210, 254, .35); }
        .dark .liv-verify__link--muted { color: #fcd34d; }

        /* Lock Member Portal sidebar items (except active Dashboard/Profile) while email is unverified */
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
            /* Disable dashboard widgets until email is verified */
            .fi-page-content .fi-wi,
            .fi-page-content .fi-wi * {
                pointer-events: none !important;
                user-select: none;
            }
            .fi-page-content .fi-wi {
                opacity: 0.45;
                filter: grayscale(0.65);
            }
        @endunless
    </style>

    <div class="liv-verify" role="alert">
        <p class="liv-verify__msg">
            @if ($linkSent)
                <strong>Link sent to {{ $user->email }}.</strong> Check your inbox or spam folder.
            @else
                <strong>Verify your email to unlock the portal.</strong> We sent a link to {{ $user->email }}.
            @endif
        </p>
        <div class="liv-verify__actions">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="liv-verify__link">Resend email</button>
            </form>
            @unless ($onProfilePage)
                <a href="{{ route('filament.member.auth.profile') }}" class="liv-verify__link liv-verify__link--muted">Change email</a>
            @endunless
        </div>
    </div>
@endif
