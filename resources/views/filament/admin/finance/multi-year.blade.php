@php
    $years = $this->getYears();
    $pillars = $this->getPillars();
    $fmt = fn ($n) => number_format((float) $n, 0);
    $pct = fn ($n) => $n === null ? '-' : number_format($n * 100, 1) . '%';
    $target = \App\Services\Finance\BudgetService::NON_DUES_TARGET;
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__controls">
            <label><span>From</span><input type="number" wire:model.live.debounce.500ms="from" style="width: 6rem"></label>
            <label><span>To</span><input type="number" wire:model.live.debounce.500ms="to" style="width: 6rem"></label>
            <p class="livcci-fin__meta">Financial sustainability target: at least {{ $target * 100 }}% of income from non-membership sources by 2030.</p>
        </div>

        <table class="livcci-fin__table">
            <thead>
                <tr>
                    <th>ZMW</th>
                    @foreach ($years as $y)
                        <th class="num">
                            {{ $y['year'] }}<br>
                            @if ($y['budget'])
                                <a class="link" href="{{ $this->budgetUrl($y['budget']->id) }}" style="text-transform: none; letter-spacing: 0">{{ \App\Models\Budget::STATUSES[$y['budget']->status] }}</a>
                            @else
                                <span style="text-transform: none; letter-spacing: 0">No budget</span>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr class="group"><td colspan="{{ count($years) + 1 }}">Budget</td></tr>
                @foreach (['dues' => 'Membership (dues) income', 'non_dues' => 'Non-dues income', 'income' => 'Total income', 'expense' => 'Expenditure', 'surplus' => 'Surplus / (deficit)'] as $key => $label)
                    <tr class="{{ in_array($key, ['income', 'surplus']) ? 'total' : '' }}">
                        <td>{{ $label }}</td>
                        @foreach ($years as $y)<td class="num {{ $key === 'surplus' && ($y['planned']['surplus'] ?? 0) < 0 ? 'bad' : '' }}">{{ $y['planned'] ? $fmt($y['planned'][$key]) : '-' }}</td>@endforeach
                    </tr>
                @endforeach
                <tr>
                    <td>Non-dues share</td>
                    @foreach ($years as $y)
                        @php $share = $y['planned']['non_dues_share'] ?? null; @endphp
                        <td class="num {{ $share === null ? '' : ($share >= $target ? 'good' : 'bad') }}">{{ $pct($share) }}</td>
                    @endforeach
                </tr>

                <tr class="group"><td colspan="{{ count($years) + 1 }}">Actual (posted)</td></tr>
                @foreach (['dues' => 'Membership (dues) income', 'non_dues' => 'Non-dues income', 'income' => 'Total income', 'expense' => 'Expenditure', 'surplus' => 'Surplus / (deficit)'] as $key => $label)
                    <tr class="{{ in_array($key, ['income', 'surplus']) ? 'total' : '' }}">
                        <td>{{ $label }}</td>
                        @foreach ($years as $y)<td class="num {{ $key === 'surplus' && $y['actual']['surplus'] < 0 ? 'bad' : '' }}">{{ $y['actual']['income'] || $y['actual']['expense'] ? $fmt($y['actual'][$key]) : '-' }}</td>@endforeach
                    </tr>
                @endforeach
                <tr>
                    <td>Non-dues share</td>
                    @foreach ($years as $y)
                        @php $share = $y['actual']['non_dues_share']; @endphp
                        <td class="num {{ $share === null ? '' : ($share >= $target ? 'good' : 'bad') }}">{{ $pct($share) }}</td>
                    @endforeach
                </tr>

                @if ($pillars)
                    <tr class="group"><td colspan="{{ count($years) + 1 }}">Budgeted spending by strategic pillar</td></tr>
                    @foreach ($pillars as $id => $title)
                        <tr>
                            <td>{{ $title }}</td>
                            @foreach ($years as $y)<td class="num">{{ isset($y['pillars'][$id]) ? $fmt($y['pillars'][$id]) : '-' }}</td>@endforeach
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <p class="muted">Each year shows its latest approved budget version, or the latest draft if none is approved yet. Tag budget lines with a strategic pillar to see spending per pillar.</p>
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
