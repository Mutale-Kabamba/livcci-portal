@php
    /** @var \App\Models\BusinessProfile $record */
    $record = $getRecord();
    $fee = (float) $record->annual_fee;
    $paid = (float) $record->total_paid;
    $balance = $record->balance;
    $pct = $fee > 0 ? min(100, round($paid / $fee * 100)) : 100;
    $threshold = (int) round(((float) \App\Models\Setting::get('membership.activation_threshold', 0.5)) * 100);
    $due = $record->balance_due_date;
    $renewal = $record->renewal_date;
    $awaiting = $record->payments()->where('status', 'pending_verification')->sum('amount');
    $registrationFee = (float) $record->registration_fee;
    $registrationOwed = $record->registration_outstanding;
@endphp

<div class="liv-fees">
    <div class="liv-fees-head">
        <div>
            <p class="liv-fees-label">Paid this year</p>
            <p class="liv-fees-paid">ZMW {{ number_format($paid, 2) }} <span>of {{ number_format($fee, 2) }}</span></p>
        </div>
        <span class="liv-fees-pct">{{ $pct }}%</span>
    </div>

    <div class="liv-fees-bar" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
        <div class="liv-fees-fill" style="width: {{ $pct }}%"></div>
        @if ($fee > 0 && $threshold > 0 && $threshold < 100)
            <span class="liv-fees-mark" style="left: {{ $threshold }}%" title="{{ $threshold }}% needed to be listed"></span>
        @endif
    </div>
    @if ($registrationOwed > 0)
        <p class="liv-fees-hint">The one-time registration fee (ZMW {{ number_format($registrationFee, 2) }}) and {{ $threshold }}% of the annual fee are needed to be listed: ZMW {{ number_format($record->amount_to_list, 2) }} still to pay.</p>
    @elseif ($fee > 0 && $pct < $threshold)
        <p class="liv-fees-hint">{{ $threshold }}% (ZMW {{ number_format($fee * $threshold / 100, 2) }}) is needed to be listed.</p>
    @endif

    <dl class="liv-fees-grid">
        @if ($registrationFee > 0)
            <div>
                <dt>Registration fee</dt>
                <dd class="{{ $registrationOwed > 0 ? 'is-due' : 'is-ok' }}">ZMW {{ number_format($registrationFee, 2) }} · {{ $registrationOwed > 0 ? 'unpaid' : 'paid' }}</dd>
            </div>
        @endif
        <div>
            <dt>Balance</dt>
            <dd class="{{ $balance > 0 ? 'is-due' : 'is-ok' }}">ZMW {{ number_format($balance, 2) }}</dd>
        </div>
        <div>
            <dt>Balance due by</dt>
            <dd class="{{ $due?->isPast() ? 'is-due' : '' }}">
                {{ $due ? $due->format('j M Y') : 'Nothing due' }}
                @if ($due?->isPast()) <small>Overdue</small> @endif
            </dd>
        </div>
        <div>
            <dt>Next renewal</dt>
            <dd>{{ $renewal ? $renewal->format('j M Y') : '—' }}</dd>
        </div>
        <div>
            <dt>Paid up to</dt>
            <dd>{{ $record->subscription_expiry ? \Illuminate\Support\Carbon::parse($record->subscription_expiry)->format('j M Y') : 'Not yet paid' }}</dd>
        </div>
    </dl>

    @if ($awaiting > 0)
        <p class="liv-fees-note">ZMW {{ number_format((float) $awaiting, 2) }} is awaiting approval and is not counted yet.</p>
    @endif
</div>
