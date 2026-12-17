@php
    $report = $this->getReport();
    $budget = $this->getBudget();
    $fmt = fn ($n) => number_format((float) $n, 2);
    $types = ['income' => 'Income', 'expense' => 'Expenditure'];
    $months = \App\Models\BudgetLine::MONTHS;
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__controls">
            <label><span>Year</span><input type="number" wire:model.live.debounce.500ms="year" min="2020" max="2100" style="width: 6rem"></label>
            <label><span>Budget</span>
                <select wire:model.live="budget">
                    <option value="">Current ({{ $budget?->label() ?? 'none' }})</option>
                    @foreach ($this->getBudgets() as $b)
                        <option value="{{ $b->id }}">{{ $b->label() }} · {{ \App\Models\Budget::STATUSES[$b->status] }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>To the end of</span>
                <select wire:model.live="month">
                    @foreach ($months as $i => $m)<option value="{{ $i + 1 }}">{{ $m }}</option>@endforeach
                </select>
            </label>
            <label><span>Cost centre</span>
                <select wire:model.live="costCentre">
                    <option value="">All</option>
                    @foreach ($this->getCostCentres() as $c)<option value="{{ $c->id }}">{{ $c->label() }}</option>@endforeach
                </select>
            </label>
            <p class="livcci-fin__meta">{{ $report['from']->format('d M Y') }} to {{ $report['to']->format('d M Y') }}</p>
        </div>

        @if (! $budget)
            <p class="muted">No budget for {{ $year }} yet: actuals only.</p>
        @endif

        @if (empty($report['rows']))
            <p class="muted">Nothing budgeted or posted for this period.</p>
        @else
            <table class="livcci-fin__table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th class="num">Budget to date</th>
                        <th class="num">Actual to date</th>
                        <th class="num">Variance</th>
                        <th class="num">Annual budget</th>
                        <th>Used of annual</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (collect($report['rows'])->groupBy(fn ($r) => $r['account']->type) as $type => $rows)
                        <tr class="group"><td colspan="6">{{ $types[$type] ?? $type }}</td></tr>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['account']->label() }}</td>
                                <td class="num">{{ $fmt($row['budget_ytd']) }}</td>
                                <td class="num">{{ $fmt($row['actual_ytd']) }}</td>
                                <td class="num {{ $row['variance'] < 0 ? 'bad' : ($row['variance'] > 0 ? 'good' : '') }}">{{ $fmt($row['variance']) }}</td>
                                <td class="num">{{ $fmt($row['budget_year']) }}</td>
                                <td>
                                    @if ($row['used'] !== null)
                                        <div class="livcci-fin__bar" title="{{ number_format($row['used'] * 100, 0) }}%"><span class="{{ $type === 'expense' && $row['used'] > 1 ? 'over' : '' }}" style="width: {{ min(100, $row['used'] * 100) }}%"></span></div>
                                    @else
                                        <span class="muted">Not budgeted</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        @php $t = $report['totals'][$type] ?? null; @endphp
                        @if ($t)
                            <tr class="total">
                                <td>Total {{ strtolower($types[$type] ?? $type) }}</td>
                                <td class="num">{{ $fmt($t['budget_ytd']) }}</td>
                                <td class="num">{{ $fmt($t['actual_ytd']) }}</td>
                                <td class="num {{ $t['variance'] < 0 ? 'bad' : 'good' }}">{{ $fmt($t['variance']) }}</td>
                                <td class="num">{{ $fmt($t['budget_year']) }}</td>
                                <td></td>
                            </tr>
                        @endif
                    @endforeach
                    @php
                        $inc = $report['totals']['income'] ?? ['budget_ytd' => 0, 'actual_ytd' => 0, 'budget_year' => 0];
                        $exp = $report['totals']['expense'] ?? ['budget_ytd' => 0, 'actual_ytd' => 0, 'budget_year' => 0];
                        $surB = $inc['budget_ytd'] - $exp['budget_ytd'];
                        $surA = $inc['actual_ytd'] - $exp['actual_ytd'];
                    @endphp
                    <tr class="total">
                        <td>Surplus / (deficit)</td>
                        <td class="num">{{ $fmt($surB) }}</td>
                        <td class="num {{ $surA < 0 ? 'bad' : '' }}">{{ $fmt($surA) }}</td>
                        <td class="num {{ $surA - $surB < 0 ? 'bad' : 'good' }}">{{ $fmt($surA - $surB) }}</td>
                        <td class="num">{{ $fmt($inc['budget_year'] - $exp['budget_year']) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
            <p class="muted">Variance is favourable (green) when income is above budget or spending is below it.</p>
        @endif
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
