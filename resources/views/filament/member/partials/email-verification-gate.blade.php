@php
    $user = auth()->user();
    $needsVerification = $user && method_exists($user, 'needsEmailVerification') && $user->needsEmailVerification();
    $justVerified = $user && $user->hasVerifiedEmail() && request()->boolean('verified');
    $onProfilePage = request()->routeIs('filament.member.auth.profile');
    $linkSent = session('status') === 'verification-link-sent';
@endphp

@if ($needsVerification || $justVerified)
    <style>
        .liv-verify { --navy: #1D2A68; margin-bottom: 1.5rem; position: relative; overflow: hidden; border-radius: 1rem; border: 1px solid #e5e7eb; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px -12px rgba(15, 23, 42, .12); }
        .liv-verify::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 4px; background: linear-gradient(180deg, #f59e0b, #d97706); }
        .liv-verify__body { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem 1.5rem; padding: 1.25rem 1.5rem 1.25rem 1.75rem; }
        .liv-verify__icon { flex: none; display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: .875rem; background: #fef3c7; color: #b45309; }
        .liv-verify__icon svg { width: 1.5rem; height: 1.5rem; }
        .liv-verify__main { flex: 1 1 22rem; min-width: 0; }
        .liv-verify__eyebrow { display: inline-flex; align-items: center; gap: .4rem; margin: 0; padding: .15rem .6rem; border-radius: 9999px; background: #fffbeb; border: 1px solid #fde68a; font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #b45309; }
        .liv-verify__eyebrow i { width: .4rem; height: .4rem; border-radius: 9999px; background: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, .2); }
        .liv-verify__title { margin: .5rem 0 0; font-size: 1.05rem; font-weight: 700; line-height: 1.35; color: var(--navy); }
        .liv-verify__text { margin: .3rem 0 0; font-size: .875rem; line-height: 1.6; color: #475569; }
        .liv-verify__email { display: inline-block; padding: 0 .4rem; border-radius: .375rem; background: #f1f5f9; font-weight: 600; color: #0f172a; word-break: break-all; }
        .liv-verify__steps { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .5rem; margin: .85rem 0 0; padding: 0; list-style: none; font-size: .75rem; font-weight: 600; color: #94a3b8; }
        .liv-verify__steps li { display: inline-flex; align-items: center; gap: .35rem; }
        .liv-verify__steps li + li::before { content: ''; width: 1rem; height: 1px; margin-right: .15rem; background: #cbd5e1; }
        .liv-verify__dot { display: grid; place-items: center; width: 1.1rem; height: 1.1rem; border-radius: 9999px; border: 1.5px solid #cbd5e1; font-size: .6rem; }
        .liv-verify__steps .is-done { color: #047857; }
        .liv-verify__steps .is-done .liv-verify__dot { border-color: #10b981; background: #10b981; color: #fff; }
        .liv-verify__steps .is-current { color: #b45309; }
        .liv-verify__steps .is-current .liv-verify__dot { border-color: #f59e0b; background: #fffbeb; }
        .liv-verify__steps .is-current .liv-verify__dot::after { content: ''; width: .4rem; height: .4rem; border-radius: 9999px; background: #f59e0b; }
        .liv-verify__actions { flex: none; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .liv-verify__actions form { margin: 0; }
        .liv-verify__btn { display: inline-flex; align-items: center; gap: .45rem; border-radius: .625rem; padding: .6rem 1rem; font-size: .825rem; font-weight: 600; line-height: 1.2; text-decoration: none; cursor: pointer; transition: background-color .15s, border-color .15s, color .15s, box-shadow .15s; }
        .liv-verify__btn svg { width: 1rem; height: 1rem; }
        .liv-verify__btn:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(29, 42, 104, .25); }
        .liv-verify__btn--primary { border: 1px solid var(--navy); background: var(--navy); color: #fff; }
        .liv-verify__btn--primary:hover { background: #152052; }
        .liv-verify__btn--ghost { border: 1px solid #e2e8f0; background: #fff; color: #334155; }
        .liv-verify__btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; color: var(--navy); }
        .liv-verify__notice { display: flex; align-items: flex-start; gap: .6rem; padding: .75rem 1.5rem .75rem 1.75rem; border-top: 1px solid #d1fae5; background: #ecfdf5; font-size: .825rem; line-height: 1.5; color: #065f46; }
        .liv-verify__notice svg { flex: none; width: 1.1rem; height: 1.1rem; margin-top: .1rem; color: #10b981; }
        .liv-verify__notice span { color: #047857; font-weight: 400; }
        .liv-verify--success::before { background: linear-gradient(180deg, #10b981, #059669); }
        .liv-verify--success .liv-verify__icon { background: #d1fae5; color: #047857; }
        .liv-verify--success .liv-verify__body { padding-block: 1rem; }

        .dark .liv-verify { border-color: rgba(255, 255, 255, .08); background: #18181b; box-shadow: none; }
        .dark .liv-verify__icon { background: rgba(245, 158, 11, .15); color: #fbbf24; }
        .dark .liv-verify__eyebrow { background: rgba(245, 158, 11, .1); border-color: rgba(245, 158, 11, .3); color: #fbbf24; }
        .dark .liv-verify__title { color: #f1f5f9; }
        .dark .liv-verify__text { color: #a1a1aa; }
        .dark .liv-verify__email { background: rgba(255, 255, 255, .08); color: #f4f4f5; }
        .dark .liv-verify__btn--primary { border-color: #4f5fb3; background: #4f5fb3; }
        .dark .liv-verify__btn--ghost { border-color: rgba(255, 255, 255, .12); background: transparent; color: #e4e4e7; }
        .dark .liv-verify__notice { border-color: rgba(16, 185, 129, .25); background: rgba(16, 185, 129, .1); color: #6ee7b7; }
        .dark .liv-verify__notice span { color: #a7f3d0; }
        .dark .liv-verify--success .liv-verify__icon { background: rgba(16, 185, 129, .15); color: #34d399; }

        @media (max-width: 640px) {
            .liv-verify__body { padding: 1.1rem 1.1rem 1.1rem 1.35rem; }
            .liv-verify__icon { display: none; }
            .liv-verify__actions { width: 100%; }
            .liv-verify__actions form, .liv-verify__actions .liv-verify__btn { flex: 1 1 auto; justify-content: center; }
            .liv-verify__notice { padding-inline: 1.35rem 1.1rem; }
        }

        @if ($needsVerification)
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
        @endif
    </style>
@endif

@if ($needsVerification)
    <section class="liv-verify" role="alert" aria-labelledby="liv-verify-title">
        <div class="liv-verify__body">
            <div class="liv-verify__icon" aria-hidden="true">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
            </div>

            <div class="liv-verify__main">
                <p class="liv-verify__eyebrow"><i></i> Action needed</p>
                <h2 class="liv-verify__title" id="liv-verify-title">Confirm your email to unlock the Member Portal</h2>
                <p class="liv-verify__text">
                    We sent a verification link to <span class="liv-verify__email">{{ $user->email }}</span>.
                    Portal resources and your directory listing stay locked until you click it.
                </p>

                <ol class="liv-verify__steps" aria-label="Progress">
                    <li class="is-done"><span class="liv-verify__dot">✓</span> Application received</li>
                    <li class="is-current" aria-current="step"><span class="liv-verify__dot"></span> Verify email</li>
                    <li><span class="liv-verify__dot"></span> Portal unlocked</li>
                </ol>
            </div>

            <div class="liv-verify__actions">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="liv-verify__btn {{ $linkSent ? 'liv-verify__btn--ghost' : 'liv-verify__btn--primary' }}">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                        {{ $linkSent ? 'Send again' : 'Resend email' }}
                    </button>
                </form>

                @unless ($onProfilePage)
                    <a href="{{ route('filament.member.auth.profile') }}" class="liv-verify__btn liv-verify__btn--ghost">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" /></svg>
                        Change email
                    </a>
                @endunless
            </div>
        </div>

        @if ($linkSent)
            <div class="liv-verify__notice" role="status">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                <p style="margin: 0;"><strong>New link sent.</strong> <span>It can take a minute to arrive. Check your spam or promotions folder if you don't see it.</span></p>
            </div>
        @endif
    </section>
@elseif ($justVerified)
    <section class="liv-verify liv-verify--success" role="status">
        <div class="liv-verify__body">
            <div class="liv-verify__icon" aria-hidden="true">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            </div>
            <div class="liv-verify__main">
                <h2 class="liv-verify__title" style="margin: 0;">Email verified</h2>
                <p class="liv-verify__text">All Member Portal resources are now unlocked.</p>
            </div>
        </div>
    </section>
@endif
