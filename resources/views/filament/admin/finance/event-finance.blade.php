@php
    $report = $this->getReport();
    $fmt = fn ($n) => number_format((float) $n, 2);
    $types = ['income' => 'Income', 'expense' => 'Costs'];
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__controls">
            <label><span>Event</span>
                <select wire:model.live="event" style="min-width: 22rem">
                    <option value="">Choose an event…</option>
                    @foreach ($this->getEvents() as $e)
                        <option value="{{ $e->id }}">{{ $e->event_date?->format('d M Y') }} · {{ $e->title }}</option>
                    @endforeach
                </select>
            </label>
            @if ($report)
                <p class="livcci-fin__meta">Cost centre <strong>{{ $report['centre']->code }}</strong> · budget: {{ $report['budget']?->label() ?? 'none for this year' }}</p>
            @endif
        </div>

        @if (! $report)
            <p class="muted">Pick an event to see its income, costs and surplus. Charge the event's costs to its cost centre on payment vouchers, and put its budget lines on the same cost centre.</p>
        @else
            <div class="livcci-fin__cards">
                <div class="livcci-fin__card">
                    <div class="row"><span class="muted">Income</span><span>{{ $fmt($report['income']['actual']) }}</span></div>
                    <div class="row"><span class="muted">Costs</span><span>{{ $fmt($report['expense']['actual']) }}</span></div>
                    <div class="row"><strong>Surplus / (deficit)</strong><strong class="{{ $report['surplus']['actual'] < 0 ? 'bad' : 'good' }}">{{ $fmt($report['surplus']['actual']) }}</strong></div>
                    <div class="row"><span class="muted">Budgeted surplus</span><span>{{ $fmt($report['surplus']['budget']) }}</span></div>
                </div>
                <div class="livcci-fin__card">
                    <div class="row"><span class="muted">Paid orders</span><span>{{ $report['tickets']['paid_orders'] }}</span></div>
                    <div class="row"><span class="muted">Free registrations</span><span>{{ $report['tickets']['free_orders'] }}</span></div>
                    <div class="row"><span class="muted">Refunded orders</span><span>{{ $report['tickets']['refunded_orders'] }}</span></div>
                    <div class="row"><span class="muted">Unpaid ticket holds</span><span>{{ $fmt($report['tickets']['unpaid']) }}</span></div>
                    <div class="row"><span class="muted">Sponsorship invoices unpaid</span><span class="{{ $report['sponsorship_due'] > 0 ? 'bad' : '' }}">{{ $fmt($report['sponsorship_due']) }}</span></div>
                </div>
            </div>

            @if ($report['rows'])
                <table class="livcci-fin__table">
                    <thead><tr><th>Account</th><th class="num">Budget</th><th class="num">Actual</th><th class="num">Variance</th></tr></thead>
                    <tbody>
                        @foreach (collect($report['rows'])->groupBy(fn ($r) => $r['account']->type) as $type => $rows)
                            <tr class="group"><td colspan="4">{{ $types[$type] ?? $type }}</td></tr>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>{{ $row['account']->label() }}</td>
                                    <td class="num">{{ $fmt($row['budget']) }}</td>
                                    <td class="num">{{ $fmt($row['actual']) }}</td>
                                    <td class="num {{ $row['variance'] < 0 ? 'bad' : ($row['variance'] > 0 ? 'good' : '') }}">{{ $fmt($row['variance']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="total">
                                <td>Total {{ strtolower($types[$type] ?? $type) }}</td>
                                <td class="num">{{ $fmt($report[$type]['budget']) }}</td>
                                <td class="num">{{ $fmt($report[$type]['actual']) }}</td>
                                <td class="num">{{ $fmt($type === 'income' ? $report[$type]['actual'] - $report[$type]['budget'] : $report[$type]['budget'] - $report[$type]['actual']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="total">
                            <td>Surplus / (deficit)</td>
                            <td class="num">{{ $fmt($report['surplus']['budget']) }}</td>
                            <td class="num {{ $report['surplus']['actual'] < 0 ? 'bad' : '' }}">{{ $fmt($report['surplus']['actual']) }}</td>
                            <td class="num">{{ $fmt($report['surplus']['actual'] - $report['surplus']['budget']) }}</td>
                        </tr>
                    </tbody>
                </table>
            @else
                <p class="muted">Nothing budgeted or posted for this event yet.</p>
            @endif
        @endif
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
