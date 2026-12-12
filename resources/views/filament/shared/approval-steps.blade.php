@php
    /** @var BusinessProfile $record */
    $record = $getRecord();
    $audience = $audience ?? 'member';
    $isMember = $audience === 'member';

    $v = $record->verification_status ?: \App\Models\BusinessProfile::VERIFICATION_PENDING;
    $payState = $record->paymentApprovalState();
    $paymentOk = $record->isPaymentApproved();
    $listed = $record->isListed();
    $blockers = $record->listingBlockers();

    $steps = [
        [
            'title' => 'Business details',
            'state' => match ($v) {
                \App\Models\BusinessProfile::VERIFICATION_APPROVED => 'done',
                \App\Models\BusinessProfile::VERIFICATION_CHANGES => 'error',
                default => 'active',
            },
            'label' => \App\Models\BusinessProfile::VERIFICATIONS[$v] ?? 'Under review',
            'meta' => match ($v) {
                \App\Models\BusinessProfile::VERIFICATION_APPROVED => trim('Approved ' . ($record->verified_at?->format('j M Y') ?? '') . ($isMember ? '' : ($record->verifier ? ' by ' . $record->verifier->name : ''))),
                \App\Models\BusinessProfile::VERIFICATION_CHANGES => $isMember ? 'Make the changes below, then resubmit.' : 'Waiting for the member to resubmit.',
                \App\Models\BusinessProfile::VERIFICATION_RESUBMITTED => 'Resubmitted ' . ($record->resubmitted_at?->format('j M Y') ?? ''),
                default => $isMember ? 'The Secretariat is checking your details and documents.' : 'Check the details and documents, then approve.',
            },
        ],
        [
            'title' => 'Payment',
            'state' => $paymentOk ? 'done' : ($payState === \App\Models\BusinessProfile::PAYMENT_AWAITING ? 'active' : 'todo'),
            'label' => $paymentOk && $payState !== \App\Models\BusinessProfile::PAYMENT_PAID ? 'Enough to be listed' : (\App\Models\BusinessProfile::PAYMENT_STATES[$payState] ?? $payState),
            'meta' => match (true) {
                $payState === \App\Models\BusinessProfile::PAYMENT_AWAITING => $isMember ? 'Your proof of payment is being checked.' : 'A proof of payment is waiting for approval.',
                $paymentOk => 'ZMW ' . number_format((float) $record->total_paid, 2) . ' of ' . number_format((float) $record->annual_fee, 2) . ' paid',
                default => 'At least 50% of the annual fee is needed.',
            },
        ],
        [
            'title' => 'Directory listing',
            'state' => $listed ? 'done' : 'todo',
            'label' => $listed ? 'Listed' : 'Not listed yet',
            'meta' => $listed ? 'Visible in the member directory.' : ($blockers[0] ?? 'Both steps above must be approved.'),
        ],
    ];
@endphp

<div class="liv-approval">
    <ol class="liv-steps">
        @foreach ($steps as $i => $step)
            <li class="liv-step liv-step--{{ $step['state'] }}">
                <span class="liv-step-icon" aria-hidden="true">
                    @switch($step['state'])
                        @case('done')
                            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                            @break
                        @case('error')
                            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 2a1 1 0 01.9.55l7 14A1 1 0 0117 18H3a1 1 0 01-.9-1.45l7-14A1 1 0 0110 2zm0 5a1 1 0 00-1 1v3a1 1 0 102 0V8a1 1 0 00-1-1zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                            @break
                        @case('active')
                            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.3.7l2.5 2.5a1 1 0 001.4-1.4L11 9.6V6z" clip-rule="evenodd"/></svg>
                            @break
                        @default
                            <span>{{ $i + 1 }}</span>
                    @endswitch
                </span>
                <div class="liv-step-body">
                    <p class="liv-step-title">{{ $step['title'] }}</p>
                    <p class="liv-step-label">{{ $step['label'] }}</p>
                    <p class="liv-step-meta">{{ $step['meta'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>

    @if ($v === \App\Models\BusinessProfile::VERIFICATION_CHANGES && (filled($record->verification_issues) || filled($record->verification_feedback)))
        <div class="liv-feedback">
            <p class="liv-feedback-title">{{ $isMember ? 'What the Secretariat needs from you' : 'Changes requested' }}</p>
            @if (filled($record->verification_issues))
                <div class="liv-feedback-tags">
                    @foreach ($record->verification_issues as $issue)
                        <span>{{ \App\Models\BusinessProfile::VERIFICATION_ISSUES[$issue] ?? $issue }}</span>
                    @endforeach
                </div>
            @endif
            @if (filled($record->verification_feedback))
                <p class="liv-feedback-text">{{ $record->verification_feedback }}</p>
            @endif
        </div>
    @endif
</div>
