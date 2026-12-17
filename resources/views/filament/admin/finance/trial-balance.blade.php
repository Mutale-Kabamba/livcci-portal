@php
    $report = $this->getReport();
    $fy = $this->getFinancialYear();
    $types = \App\Models\Account::TYPES;
    $fmt = fn ($n) => $n ? number_format($n, 2) : '';
@endphp
<x-filament-panels::page>
    <div class="livcci-tb">
        <div class="livcci-tb__controls">
            <label>
                <span>Financial year</span>
                <select wire:model.live="year">
                    @foreach ($this->getYears() as $y)
                        <option value="{{ $y }}">FY {{ $y }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>As at</span>
                <input type="date" wire:model.live="asAt" min="{{ $fy->starts_on?->toDateString() }}" max="{{ $fy->ends_on?->toDateString() }}">
            </label>
            <p class="livcci-tb__meta">
                {{ $report['from']->format('d M Y') }} to {{ $report['as_at']->format('d M Y') }} ·
                {{ \App\Models\FinancialYear::STATUSES[$fy->status] ?? 'Open' }}
            </p>
        </div>

        @if (empty($report['rows']))
            <p class="livcci-tb__empty">No posted entries for this period yet.</p>
        @else
            <table class="livcci-tb__table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th class="num">Debit (ZMW)</th>
                        <th class="num">Credit (ZMW)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (collect($report['rows'])->groupBy('type') as $type => $rows)
                        <tr class="livcci-tb__group"><td colspan="3">{{ $types[$type] ?? $type }}</td></tr>
                        @foreach ($rows as $row)
                            <tr>
                                <td>
                                    @if ($row['account'])
                                        <a href="{{ $this->ledgerUrl($row['account']) }}">{{ $row['label'] }}</a>
                                    @else
                                        {{ $row['label'] }}
                                    @endif
                                </td>
                                <td class="num">{{ $fmt($row['debit']) }}</td>
                                <td class="num">{{ $fmt($row['credit']) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Totals</td>
                        <td class="num">{{ number_format($report['debit'], 2) }}</td>
                        <td class="num">{{ number_format($report['credit'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
            <p class="livcci-tb__status {{ $report['balanced'] ? 'is-ok' : 'is-bad' }}">
                {{ $report['balanced'] ? 'The books balance.' : 'Out of balance by ZMW ' . number_format(abs($report['debit'] - $report['credit']), 2) . '. Check for entries posted outside the ledger service.' }}
            </p>
        @endif
    </div>

    <style>
        .livcci-tb { display: grid; gap: 1rem; }
        .livcci-tb__controls { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; }
        .livcci-tb__controls label { display: grid; gap: .25rem; font-size: .8rem; color: rgb(107 114 128); }
        .livcci-tb__controls select, .livcci-tb__controls input { border: 1px solid rgb(209 213 219); border-radius: .5rem; padding: .4rem .6rem; font-size: .9rem; color: inherit; background: transparent; }
        .livcci-tb__meta { font-size: .85rem; color: rgb(107 114 128); margin-left: auto; }
        .livcci-tb__table { width: 100%; border-collapse: collapse; font-size: .9rem; background: white; border-radius: .75rem; overflow: hidden; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); }
        .dark .livcci-tb__table { background: rgb(17 24 39); box-shadow: 0 0 0 1px rgb(255 255 255 / .08); }
        .livcci-tb__table th, .livcci-tb__table td { padding: .55rem 1rem; border-bottom: 1px solid rgb(0 0 0 / .05); text-align: left; }
        .livcci-tb__table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: rgb(107 114 128); }
        .livcci-tb__table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .livcci-tb__table a { color: var(--primary-600); }
        .livcci-tb__group td { font-weight: 600; background: rgb(0 0 0 / .02); font-size: .8rem; }
        .livcci-tb__table tfoot td { font-weight: 700; border-top: 2px solid rgb(0 0 0 / .15); }
        .livcci-tb__status { font-size: .9rem; font-weight: 600; }
        .livcci-tb__status.is-ok { color: rgb(22 163 74); }
        .livcci-tb__status.is-bad { color: rgb(220 38 38); }
        .livcci-tb__empty { color: rgb(107 114 128); }
    </style>
</x-filament-panels::page>
