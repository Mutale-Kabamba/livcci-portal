@php
    $d = $this->getData();
    $fmt = fn ($n) => number_format((float) $n, 2);
    $short = fn ($n) => number_format((float) $n, 0);
    $pct = fn ($n) => $n === null ? '-' : number_format($n * 100, 1) . '%';
    $max = max(1, collect($d['months'])->flatMap(fn ($m) => [$m['income'], $m['expense']])->max());
    $colors = ['danger' => 'rgb(220 38 38)', 'warning' => 'rgb(217 119 6)', 'info' => 'rgb(37 99 235)'];
    $year = $d['today']->year;
@endphp
<x-filament-panels::page>
    <div class="livcci-fin">
        <div class="livcci-fin__cards">
            <div class="livcci-fin__card">
                <h3>Cash and bank</h3>
                @foreach ($d['banks'] as $b)
                    <div class="row">
                        <span class="muted">{{ $b['bank']->name }}
                            @if ($b['bank']->kind !== 'cash')
                                <br><small>{{ $b['reconciled_to'] ? 'reconciled to ' . \Illuminate\Support\Carbon::parse($b['reconciled_to'])->format('d M') : 'never reconciled' }}{{ $b['unmatched'] ? ' · ' . $b['unmatched'] . ' unmatched' : '' }}</small>
                            @endif
                        </span>
                        <span class="{{ $b['balance'] < 0 ? 'bad' : '' }}">{{ $fmt($b['balance']) }}</span>
                    </div>
                @endforeach
                <div class="row"><strong>Total</strong><strong>{{ $fmt($d['cash_total']) }}</strong></div>
            </div>

            <div class="livcci-fin__card">
                <h3>Owed and owing</h3>
                <div class="row"><span class="muted">Members owe (subscriptions & fees)</span><span>{{ $fmt($d['position']['member_receivables']) }}</span></div>
                <div class="row"><span class="muted">Customers & sponsors owe</span><span>{{ $fmt($d['position']['other_receivables']) }}</span></div>
                <div class="row"><span class="muted">We owe suppliers</span><span>{{ $fmt($d['position']['payables']) }}</span></div>
                <div class="row"><span class="muted">Paid in advance by members</span><span>{{ $fmt($d['position']['member_credits']) }}</span></div>
                <div class="row"><span class="muted">Restricted grant funds held</span><span>{{ $fmt($d['position']['grant_funds']) }}</span></div>
                <div class="row"><span class="muted"><a class="link" href="{{ \App\Filament\Pages\ArrearsRegister::getUrl() }}">Subscription arrears</a> ({{ $d['arrears']['members'] }} members)</span><span class="{{ $d['arrears']['total'] > 0 ? 'bad' : '' }}">{{ $fmt($d['arrears']['total']) }}</span></div>
            </div>

            <div class="livcci-fin__card">
                <h3>{{ $year }} to date</h3>
                <div class="row"><span class="muted">Income (budget {{ $short($d['ytd']['income']['budget_ytd']) }})</span><span>{{ $fmt($d['ytd']['income']['actual_ytd']) }}</span></div>
                <div class="row"><span class="muted">Expenditure (budget {{ $short($d['ytd']['expense']['budget_ytd']) }})</span><span>{{ $fmt($d['ytd']['expense']['actual_ytd']) }}</span></div>
                <div class="row"><strong>Surplus / (deficit)</strong><strong class="{{ $d['ytd']['surplus'] < 0 ? 'bad' : 'good' }}">{{ $fmt($d['ytd']['surplus']) }}</strong></div>
                <div class="row"><span class="muted">Budgeted surplus to date</span><span>{{ $fmt($d['ytd']['budget_surplus']) }}</span></div>
                <div class="row"><span class="muted"><a class="link" href="{{ \App\Filament\Pages\NonDuesTracker::getUrl() }}">Non-dues share</a> (target {{ $pct($d['non_dues']['target']) }})</span>
                    <span class="{{ $d['non_dues']['share'] !== null && $d['non_dues']['target'] ? ($d['non_dues']['share'] >= $d['non_dues']['target'] ? 'good' : 'bad') : '' }}">{{ $pct($d['non_dues']['share']) }}</span></div>
                <span class="muted"><small>{{ $d['budget'] ? 'Budget: ' . $d['budget']->label() : 'No budget for ' . $year }} · <a class="link" href="{{ \App\Filament\Pages\BudgetVsActual::getUrl() }}">budget vs actual</a></small></span>
            </div>
        </div>

        <div class="livcci-fin__cards" style="grid-template-columns: minmax(0, 3fr) minmax(0, 2fr)">
            <div class="livcci-fin__card">
                <h3>Needs attention</h3>
                @forelse ($d['alerts'] as $a)
                    <div style="display: flex; gap: .5rem; align-items: baseline">
                        <span style="width: .55rem; height: .55rem; border-radius: 9999px; background: {{ $colors[$a['level']] }}; flex: none; transform: translateY(-.05rem)"></span>
                        @if ($a['url'])<a class="link" href="{{ $a['url'] }}">{{ $a['text'] }}</a>@else<span>{{ $a['text'] }}</span>@endif
                    </div>
                @empty
                    <span class="good">Nothing outstanding.</span>
                @endforelse
            </div>

            <div class="livcci-fin__card">
                <h3>Month by month, {{ $year }}</h3>
                <table style="width: 100%; font-size: .8rem">
                    @foreach ($d['months'] as $m)
                        <tr>
                            <td style="width: 2.5rem" class="muted">{{ $m['label'] }}</td>
                            <td>
                                <div title="Income {{ $fmt($m['income']) }}" style="height: .45rem; border-radius: 9999px; background: rgb(22 163 74); width: {{ $m['income'] / $max * 100 }}%; min-width: 1px"></div>
                                <div title="Expenditure {{ $fmt($m['expense']) }}" style="height: .45rem; border-radius: 9999px; background: rgb(220 38 38 / .75); width: {{ $m['expense'] / $max * 100 }}%; margin-top: 2px; min-width: 1px"></div>
                            </td>
                            <td class="muted" style="text-align: right; white-space: nowrap; width: 7rem; font-variant-numeric: tabular-nums">{{ $short($m['income'] - $m['expense']) }}</td>
                        </tr>
                    @endforeach
                </table>
                <span class="muted"><small><span style="color: rgb(22 163 74)">■</span> income <span style="color: rgb(220 38 38)">■</span> expenditure · right: surplus for the month</small></span>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: .5rem">
            <x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Resources\PaymentVouchers\PaymentVoucherResource::getUrl('create')" icon="heroicon-o-document-plus">New payment voucher</x-filament::button>
            <x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Resources\SalesInvoices\SalesInvoiceResource::getUrl('create')" icon="heroicon-o-receipt-percent">New sales invoice</x-filament::button>
            <x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Resources\JournalEntries\JournalEntryResource::getUrl('create')" icon="heroicon-o-pencil-square">Journal entry</x-filament::button>
            <x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Pages\FinancialStatements::getUrl()" icon="heroicon-o-document-chart-bar">Financial statements</x-filament::button>
            <x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Resources\TreasurerReports\TreasurerReportResource::getUrl('index')" icon="heroicon-o-presentation-chart-line">AGM report</x-filament::button>
        </div>
    </div>
    @include('filament.admin.finance.partials.report-styles')
</x-filament-panels::page>
