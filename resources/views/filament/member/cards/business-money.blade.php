@php
    /** @var \App\Models\BusinessProfile $record */
    $record = isset($getRecord) ? $getRecord() : $record;
    $fee = (float) $record->annual_fee;
    $paid = (float) $record->total_paid;
    $pct = $fee > 0 ? min(100, round($paid / $fee * 100)) : 100;
    $due = $record->balance_due_date;
    $blockers = $record->isListed() ? [] : $record->listingBlockers();
@endphp
<div class="liv-card-money">
    <div class="liv-card-money-row">
        <span><strong>ZMW {{ number_format($paid, 2) }}</strong> paid of {{ number_format($fee, 2) }}</span>
        <span class="{{ $record->balance > 0 ? 'is-due' : 'is-ok' }}">Balance ZMW {{ number_format($record->balance, 2) }}</span>
    </div>
    <div class="liv-fees-bar"><div class="liv-fees-fill" style="width: {{ $pct }}%"></div></div>
    <div class="liv-card-money-row liv-card-money-dates">
        <span>{{ $due ? 'Due ' . $due->format('j M Y') : 'Nothing due' }}@if ($due?->isPast()) · <b class="is-due">Overdue</b>@endif</span>
        <span>Renews {{ $record->renewal_date?->format('j M Y') ?? '—' }}</span>
    </div>
    @if ($blockers)
        <p class="liv-card-money-next">Next: {{ $blockers[0] }}</p>
    @endif
</div>
