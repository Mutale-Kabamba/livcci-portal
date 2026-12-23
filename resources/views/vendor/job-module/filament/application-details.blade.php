{{-- LivCCI override of thinker/laravel-job-module's application details modal. Styled in public/css/livcci-filament.css (.jm-*). --}}
@php
    $status = $application->status;
    $answers = $application->displayAnswers();
    $initials = collect(preg_split('/\s+/', trim($application->applicant_name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $isList = fn (array $a) => $a['type'] === 'text' && preg_match('/\blanguages?\b/i', $a['label']) && $a['display'] !== '';
    $fileSize = fn (int $bytes) => $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
@endphp

<div class="jm-details">
    {{-- Applicant --}}
    <div class="jm-hero">
        <div class="jm-avatar" aria-hidden="true">{{ $initials ?: '?' }}</div>
        <div class="jm-hero-main">
            <p class="jm-hero-name">{{ $application->applicant_name }}</p>
            <p class="jm-hero-sub">Applied for <strong>{{ $application->listing?->title ?? 'a removed listing' }}</strong></p>
            <div class="jm-contact">
                <a href="mailto:{{ $application->applicant_email }}" class="jm-chip-link">
                    <x-filament::icon icon="heroicon-o-envelope" class="jm-icon" />{{ $application->applicant_email }}
                </a>
                @if ($application->applicant_phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $application->applicant_phone) }}" class="jm-chip-link">
                        <x-filament::icon icon="heroicon-o-phone" class="jm-icon" />{{ $application->applicant_phone }}
                    </a>
                @endif
            </div>
        </div>
        <div class="jm-hero-side">
            <span class="jm-status jm-status--{{ $status->value }}">{{ $status->label() }}</span>
            <span class="jm-muted">{{ $application->created_at?->format('j M Y, H:i') }}</span>
            <span class="jm-ref">{{ $application->reference_code }}</span>
        </div>
    </div>

    {{-- Answers --}}
    @if ($answers)
        <section class="jm-section">
            <h3 class="jm-section-title">Answers</h3>
            <dl class="jm-answers">
                @foreach ($answers as $answer)
                    <div class="jm-answer">
                        <dt>{{ $answer['label'] }}</dt>
                        <dd>
                            @if ($answer['display'] === '')
                                <span class="jm-muted">Not answered</span>
                            @elseif ($answer['type'] === 'checkbox')
                                <span class="jm-pill {{ $answer['display'] === 'Yes' ? 'jm-pill--yes' : 'jm-pill--no' }}">{{ $answer['display'] }}</span>
                            @elseif ($isList($answer))
                                <span class="jm-tags">
                                    @foreach (array_filter(array_map('trim', explode(',', $answer['display']))) as $item)
                                        <span class="jm-tag">{{ $item }}</span>
                                    @endforeach
                                </span>
                            @elseif (in_array($answer['type'], ['url'], true))
                                <a href="{{ $answer['display'] }}" target="_blank" rel="noopener noreferrer" class="jm-link">{{ $answer['display'] }}</a>
                            @else
                                <span class="jm-pre">{{ $answer['display'] }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Documents --}}
    @if ($application->documents->isNotEmpty())
        <section class="jm-section">
            <h3 class="jm-section-title">Documents <span class="jm-count">{{ $application->documents->count() }}</span></h3>
            <ul class="jm-files">
                @foreach ($application->documents as $doc)
                    @php $url = route('job-module.web.documents.show', [$application->id, $doc->id]); @endphp
                    <li class="jm-file">
                        <span class="jm-file-ext">{{ strtoupper(pathinfo($doc->original_name, PATHINFO_EXTENSION)) ?: 'FILE' }}</span>
                        <span class="jm-file-main">
                            <span class="jm-file-label">{{ $doc->label }}</span>
                            <span class="jm-file-name">{{ $doc->original_name }} · {{ $fileSize((int) $doc->size) }}</span>
                        </span>
                        <span class="jm-file-actions">
                            <a href="{{ $url }}?inline=1" target="_blank" rel="noopener" class="jm-btn">
                                <x-filament::icon icon="heroicon-o-eye" class="jm-icon" />View
                            </a>
                            <a href="{{ $url }}" class="jm-btn">
                                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="jm-icon" />Download
                            </a>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Interviews --}}
    @if ($application->interviewRounds->isNotEmpty())
        <section class="jm-section">
            <h3 class="jm-section-title">Interviews</h3>
            <ol class="jm-rounds">
                @foreach ($application->interviewRounds as $round)
                    <li class="jm-round">
                        <span class="jm-round-no">{{ $round->round_number }}</span>
                        <span>
                            <span class="jm-file-label">{{ $round->heading() }}</span>
                            <span class="jm-file-name">{{ collect([$round->dateLabel(), $round->timeLabel(), $round->whereLabel()])->filter()->implode(' · ') }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Private notes --}}
    @if ($application->reviewer_notes)
        <section class="jm-notes">
            <h3 class="jm-section-title">
                <x-filament::icon icon="heroicon-o-lock-closed" class="jm-icon" />Private notes
            </h3>
            <p class="jm-pre">{{ $application->reviewer_notes }}</p>
            <p class="jm-muted jm-small">Only you and the Chamber can see these. They are never sent to the applicant.</p>
        </section>
    @endif
</div>
