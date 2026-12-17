@php
    $statement = $this->getStatementLines();
    $ledger = $this->getLedgerLines();
    $s = $this->getSummary();
    $money = fn ($n) => number_format((float) $n, 2);
@endphp
<x-filament-panels::page>
    <div class="livcci-rec">
        <section class="livcci-rec__summary">
            <label>
                <span>As at</span>
                <input type="date" wire:model.live="asAt">
            </label>
            <label>
                <span>Statement balance (ZMW)</span>
                <input type="number" step="0.01" wire:model.live.debounce.500ms="statementBalance" placeholder="{{ $s['statement_balance'] !== null ? $money($s['statement_balance']) : 'From the statement' }}">
            </label>
            <dl>
                <div><dt>Balance in the books</dt><dd>{{ $money($s['ledger_balance']) }}</dd></div>
                <div><dt>less receipts not yet in the bank</dt><dd>({{ $money($s['uncleared_receipts']) }})</dd></div>
                <div><dt>add payments not yet through the bank</dt><dd>{{ $money($s['unpresented_payments']) }}</dd></div>
                <div><dt>add bank-only money in, not yet booked</dt><dd>{{ $money($s['unrecorded_in']) }}</dd></div>
                <div><dt>less bank-only money out, not yet booked</dt><dd>({{ $money($s['unrecorded_out']) }})</dd></div>
                <div class="is-total"><dt>Expected statement balance</dt><dd>{{ $money($s['expected_statement']) }}</dd></div>
                @if ($s['difference'] !== null)
                    <div class="is-total {{ abs($s['difference']) < 0.005 ? 'is-ok' : 'is-bad' }}">
                        <dt>Statement balance {{ $money($s['statement_balance']) }} · difference</dt><dd>{{ $money($s['difference']) }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <div class="livcci-rec__bar">
            <span>Pick a statement line and the matching ledger line.</span>
            <x-filament::button size="sm" wire:click="matchSelected" :disabled="! ($statementLineId && $ledgerLineId)" icon="heroicon-o-link">Match selected</x-filament::button>
        </div>

        <div class="livcci-rec__cols">
            <section>
                <h3>Bank statement · not matched ({{ $statement->count() }})</h3>
                @forelse ($statement as $line)
                    <div wire:key="st-{{ $line->id }}" class="livcci-rec__row {{ $statementLineId === $line->id ? 'is-picked' : '' }}" wire:click="selectStatement({{ $line->id }})">
                        <span class="d">{{ $line->transaction_date->format('d M Y') }}</span>
                        <span class="t">{{ $line->description }} @if ($line->reference)<small>{{ $line->reference }}</small>@endif</span>
                        <span class="a {{ $line->amount < 0 ? 'out' : 'in' }}">{{ $money($line->amount) }}</span>
                        <span class="x" wire:click.stop>
                            {{ ($this->bookAction)(['line' => $line->id]) }}
                            <button type="button" wire:click="ignore({{ $line->id }})">Ignore</button>
                        </span>
                    </div>
                @empty
                    <p class="livcci-rec__empty">Nothing to match. Import a statement to start.</p>
                @endforelse
            </section>

            <section>
                <h3>Books · not yet seen on a statement ({{ $ledger->count() }})</h3>
                @forelse ($ledger as $line)
                    @php $amt = \App\Services\Finance\BankReconciliationService::signed($line); @endphp
                    <div wire:key="lg-{{ $line->id }}" class="livcci-rec__row {{ $ledgerLineId === $line->id ? 'is-picked' : '' }}" wire:click="selectLedger({{ $line->id }})">
                        <span class="d">{{ $line->entry->entry_date->format('d M Y') }}</span>
                        <span class="t">{{ $line->entry->description }}<small>{{ $line->entry->number }}{{ $line->entry->reference ? ' · ' . $line->entry->reference : '' }}</small></span>
                        <span class="a {{ $amt < 0 ? 'out' : 'in' }}">{{ $money($amt) }}</span>
                    </div>
                @empty
                    <p class="livcci-rec__empty">Every entry is matched.</p>
                @endforelse
            </section>
        </div>

        @php $recent = $this->getRecentlyMatched(); @endphp
        @if ($recent->isNotEmpty())
            <section>
                <h3>Recently matched or ignored</h3>
                @foreach ($recent as $line)
                    <div wire:key="rm-{{ $line->id }}" class="livcci-rec__row is-done">
                        <span class="d">{{ $line->transaction_date->format('d M Y') }}</span>
                        <span class="t">{{ $line->description }}<small>{{ $line->status === 'ignored' ? 'Ignored' : 'Matched to ' . $line->journalLine?->entry?->number }}</small></span>
                        <span class="a {{ $line->amount < 0 ? 'out' : 'in' }}">{{ $money($line->amount) }}</span>
                        <span class="x"><button type="button" wire:click="unmatch({{ $line->id }})">Undo</button></span>
                    </div>
                @endforeach
            </section>
        @endif
    </div>

    <style>
        .livcci-rec { display: grid; gap: 1rem; font-size: .875rem; }
        .livcci-rec h3 { font-weight: 600; margin-bottom: .5rem; }
        .livcci-rec__summary { display: flex; flex-wrap: wrap; gap: 1rem 2rem; align-items: start; padding: 1rem; border-radius: .75rem; background: white; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); }
        .dark .livcci-rec__summary, .dark .livcci-rec__row { background: rgb(17 24 39); box-shadow: 0 0 0 1px rgb(255 255 255 / .08); }
        .livcci-rec__summary label { display: grid; gap: .25rem; font-size: .8rem; color: rgb(107 114 128); }
        .livcci-rec__summary input { border: 1px solid rgb(209 213 219); border-radius: .5rem; padding: .4rem .6rem; background: transparent; color: inherit; }
        .livcci-rec__summary dl { margin-left: auto; min-width: 22rem; display: grid; gap: .2rem; }
        .livcci-rec__summary dl div { display: flex; justify-content: space-between; gap: 1rem; }
        .livcci-rec__summary dt { color: rgb(107 114 128); }
        .livcci-rec__summary dd { font-variant-numeric: tabular-nums; }
        .livcci-rec__summary .is-total { border-top: 1px solid rgb(0 0 0 / .1); padding-top: .2rem; font-weight: 600; }
        .livcci-rec__summary .is-ok dd { color: rgb(22 163 74); }
        .livcci-rec__summary .is-bad dd { color: rgb(220 38 38); }
        .livcci-rec__bar { display: flex; justify-content: space-between; align-items: center; color: rgb(107 114 128); }
        .livcci-rec__cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media (max-width: 1024px) { .livcci-rec__cols { grid-template-columns: 1fr; } }
        .livcci-rec__row { display: grid; grid-template-columns: 6.5rem 1fr auto auto; gap: .75rem; align-items: center; padding: .5rem .75rem; margin-bottom: .35rem; border-radius: .5rem; background: white; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); cursor: pointer; }
        .livcci-rec__row.is-picked { box-shadow: 0 0 0 2px var(--primary-500); }
        .livcci-rec__row.is-done { cursor: default; opacity: .8; }
        .livcci-rec__row .d { color: rgb(107 114 128); font-size: .8rem; }
        .livcci-rec__row small { display: block; color: rgb(107 114 128); font-size: .75rem; }
        .livcci-rec__row .a { font-variant-numeric: tabular-nums; font-weight: 600; text-align: right; }
        .livcci-rec__row .a.in { color: rgb(22 163 74); }
        .livcci-rec__row .a.out { color: rgb(220 38 38); }
        .livcci-rec__row .x { display: flex; gap: .5rem; font-size: .75rem; }
        .livcci-rec__row .x button { color: rgb(107 114 128); text-decoration: underline; }
        .livcci-rec__empty { color: rgb(107 114 128); }
    </style>
</x-filament-panels::page>
