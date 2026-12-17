@php
    $data = \App\Filament\Pages\FinancialStatements::data($this->getFinancialYear());
    $fy = $data['fy'];
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__controls">
            <label><span>Financial year</span>
                <select wire:model.live="year">
                    @foreach ($this->getYears() as $y)<option value="{{ $y }}">FY {{ $y }}</option>@endforeach
                </select>
            </label>
            <p class="livcci-fin__meta">
                {{ \App\Models\FinancialYear::STATUSES[$fy->status] ?? $fy->status }}
                @if ($fy->status === 'audited') · audited by {{ $fy->auditor_name }} ({{ \App\Models\FinancialYear::OPINIONS[$fy->audit_opinion] ?? '' }} opinion)
                @else · <strong>draft, not audited</strong>
                @endif
                · <a class="link" href="{{ \App\Filament\Pages\TrialBalance::getUrl(['year' => $fy->year]) }}">trial balance</a>
            </p>
        </div>

        @if ($data['changes'])
            <p class="bad">The books for FY {{ $fy->year }} have changed since the year was closed:
                @foreach ($data['changes'] as $k => $c) {{ str_replace('_', ' ', $k) }} was {{ number_format($c['was'], 2) }}, now {{ number_format($c['now'], 2) }}@if (! $loop->last);@endif @endforeach
            </p>
        @endif

        <div class="livcci-fin__statements">
            @include('finance.statements-tables', ['ie' => $data['ie'], 'bs' => $data['bs'], 'tableClass' => 'livcci-fin__table'])
        </div>
    </div>
    <style>.livcci-fin__statements h3 { font-weight: 700; font-size: 1rem; margin: .5rem 0; } .livcci-fin__statements table { margin-bottom: 1.5rem; }</style>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
