<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\CostCentre;
use App\Models\DepreciationCharge;
use App\Models\DepreciationRun;
use App\Models\FinanceAuditLog;
use App\Models\FixedAsset;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The asset register and its books: purchase, monthly depreciation (catch-up, so it can be run
 * monthly or once a year), disposal or write-off, and a check that the register agrees with the ledger.
 */
class FixedAssetService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    /** Add an asset to the register and, unless it is already in the books, post its purchase. */
    public function register(array $data, ?User $by = null): FixedAsset
    {
        $data = $this->normalise($data);

        return DB::transaction(function () use ($data, $by) {
            $asset = FixedAsset::create($data + ['created_by' => $by?->id, 'status' => FixedAsset::ACTIVE]);
            $entry = $this->postAcquisition($asset, $by);
            if ($entry) {
                $asset->forceFill(['acquisition_journal_entry_id' => $entry->id])->saveQuietly();
            }
            FinanceAuditLog::record('asset.registered', "{$asset->tag} {$asset->name}, cost ZMW " . number_format((float) $asset->cost, 2), $asset);

            return $asset->fresh();
        });
    }

    /** Defaults from the category; opening assets get their accumulated depreciation worked out if left blank. */
    public function normalise(array $data): array
    {
        [, $method, $life, $rate] = FixedAsset::CATEGORIES[$data['category'] ?? 'other'] ?? FixedAsset::CATEGORIES['other'];
        $data['method'] ??= $method;
        if ($data['method'] === 'straight_line') {
            $data['useful_life_years'] = $data['useful_life_years'] ?? $life;
        }
        if ($data['method'] === 'reducing_balance') {
            $data['rate'] = $data['rate'] ?? $rate;
        }
        $data['residual_value'] = (float) ($data['residual_value'] ?? 0);
        $data['acquisition_source'] ??= 'existing';

        if ((float) ($data['cost'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['cost' => 'Enter what the asset cost.']);
        }
        if ($data['residual_value'] > (float) $data['cost']) {
            throw ValidationException::withMessages(['residual_value' => 'The residual value cannot be more than the cost.']);
        }
        if ($data['method'] === 'straight_line' && (float) ($data['useful_life_years'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['useful_life_years' => 'Enter the useful life in years.']);
        }
        if ($data['method'] === 'reducing_balance' && ((float) ($data['rate'] ?? 0) <= 0 || (float) $data['rate'] >= 100)) {
            throw ValidationException::withMessages(['rate' => 'Enter a yearly rate between 0 and 100%.']);
        }
        if ($data['acquisition_source'] === 'bank' && empty($data['bank_account_id'])) {
            throw ValidationException::withMessages(['bank_account_id' => 'Choose the account it was paid from.']);
        }

        if ($data['acquisition_source'] === 'opening') {
            $data['opening_date'] = Carbon::parse($data['opening_date'] ?? now()->subYear()->endOfYear());
            if (Carbon::parse($data['acquired_on'])->gt($data['opening_date'])) {
                throw ValidationException::withMessages(['opening_date' => 'An opening-balance asset must have been bought on or before the opening date.']);
            }
            if (($data['opening_accumulated_depreciation'] ?? null) === null || $data['opening_accumulated_depreciation'] === '') {
                $data['opening_accumulated_depreciation'] = $this->target(new FixedAsset($data), $data['opening_date']);
            }
            $max = (float) $data['cost'] - $data['residual_value'];
            if ((float) $data['opening_accumulated_depreciation'] > $max + 0.005) {
                throw ValidationException::withMessages(['opening_accumulated_depreciation' => 'Accumulated depreciation cannot be more than cost less residual value.']);
            }
        } else {
            $data['opening_date'] = null;
            $data['opening_accumulated_depreciation'] = 0;
        }
        if ($data['acquisition_source'] !== 'bank') {
            $data['bank_account_id'] = null;
        }

        return $data;
    }

    /**
     * Depreciation that should have been charged from the start of the asset's life to the given date,
     * by its method alone (a full month in the month of purchase).
     */
    public function target(FixedAsset $asset, CarbonInterface $to): float
    {
        if ($asset->method === 'none' || ! $asset->acquired_on) {
            return 0.0;
        }
        $start = Carbon::parse($asset->acquired_on)->startOfMonth();
        $end = Carbon::parse($to)->startOfMonth();
        if ($end->lt($start)) {
            return 0.0;
        }
        $months = $start->diffInMonths($end) + 1;
        $cost = (float) $asset->cost;
        $depreciable = max(0, $cost - (float) $asset->residual_value);

        $value = match ($asset->method) {
            'straight_line' => $depreciable * $months / max(1, (float) $asset->useful_life_years * 12),
            'reducing_balance' => $cost - $cost * pow(1 - (float) $asset->rate / 100, $months / 12),
            default => 0,
        };

        return round(min($depreciable, max(0, $value)), 2);
    }

    /** Depreciation still to charge for an asset up to the given date. */
    public function due(FixedAsset $asset, CarbonInterface $to): float
    {
        if ($asset->status !== FixedAsset::ACTIVE) {
            return 0.0;
        }
        $to = Carbon::parse($to);
        $since = $asset->opening_date ? $this->target($asset, $asset->opening_date) : 0.0;
        $max = (float) $asset->cost - (float) $asset->residual_value;
        $owed = min($max, (float) $asset->opening_accumulated_depreciation + max(0, $this->target($asset, $to) - $since));

        return round(max(0, $owed - $asset->accumulatedDepreciation()), 2);
    }

    /** Preview of a run: [asset, amount] for every asset with depreciation due. */
    public function preview(CarbonInterface $periodEnd): array
    {
        return FixedAsset::active()->orderBy('tag')->get()
            ->map(fn (FixedAsset $a) => ['asset' => $a, 'amount' => $this->due($a, $periodEnd)])
            ->filter(fn ($row) => $row['amount'] >= 0.01)
            ->values()->all();
    }

    /** Post depreciation on every asset in use up to the end of the given month. */
    public function run(CarbonInterface|string $periodEnd, ?User $by = null): DepreciationRun
    {
        $periodEnd = Carbon::parse($periodEnd)->endOfMonth()->startOfDay();
        $latest = DepreciationRun::max('period_end');
        if ($latest && Carbon::parse($latest)->gte($periodEnd)) {
            throw ValidationException::withMessages(['period_end' => 'Depreciation has already been run to ' . Carbon::parse($latest)->format('d M Y') . '.']);
        }

        $rows = $this->preview($periodEnd);
        if (! $rows) {
            throw ValidationException::withMessages(['period_end' => 'There is no depreciation to charge up to ' . $periodEnd->format('d M Y') . '.']);
        }

        return DB::transaction(function () use ($rows, $periodEnd, $by) {
            $total = round(array_sum(array_column($rows, 'amount')), 2);
            $run = DepreciationRun::create(['period_end' => $periodEnd, 'total' => $total, 'created_by' => $by?->id]);

            $lines = [];
            foreach (collect($rows)->groupBy(fn ($r) => $this->centreFor($r['asset'])) as $centre => $group) {
                $lines[] = ['account_id' => Account::system('depreciation')->id, 'cost_centre_id' => $centre, 'debit' => round($group->sum('amount'), 2)];
            }
            $lines[] = ['account_id' => Account::system('accumulated_depreciation')->id, 'credit' => $total];

            $entry = $this->ledger->post([
                'entry_date' => $periodEnd,
                'description' => 'Depreciation to ' . $periodEnd->format('d M Y') . ' (' . count($rows) . ' assets)',
                'source' => $run,
                'source_event' => 'posted',
                'type' => 'auto',
            ], $lines, $by);

            $run->update(['journal_entry_id' => $entry->id]);
            foreach ($rows as $row) {
                DepreciationCharge::create([
                    'fixed_asset_id' => $row['asset']->id, 'depreciation_run_id' => $run->id,
                    'journal_entry_id' => $entry->id, 'period_end' => $periodEnd, 'amount' => $row['amount'],
                ]);
            }
            FinanceAuditLog::record('depreciation.run', 'Depreciation to ' . $periodEnd->format('d M Y') . ': ZMW ' . number_format($total, 2) . " ({$entry->number})", $run);

            return $run;
        });
    }

    /**
     * Take an asset off the register: sold (with proceeds) or written off (lost, stolen, scrapped).
     * Depreciation is brought up to date first; any difference from book value is a gain or loss.
     */
    public function dispose(FixedAsset $asset, CarbonInterface|string $on, float $proceeds = 0, ?BankAccount $into = null, ?string $reason = null, ?User $by = null): FixedAsset
    {
        if ($asset->status !== FixedAsset::ACTIVE) {
            throw ValidationException::withMessages(['status' => 'This asset is no longer in use.']);
        }
        $on = Carbon::parse($on)->startOfDay();
        if ($on->lt($asset->acquired_on)) {
            throw ValidationException::withMessages(['on' => 'The disposal date is before the purchase date.']);
        }
        if ($proceeds < 0 || ($proceeds > 0 && ! $into)) {
            throw ValidationException::withMessages(['bank_account_id' => 'Choose the account the sale proceeds went into.']);
        }

        return DB::transaction(function () use ($asset, $on, $proceeds, $into, $reason, $by) {
            $final = $this->due($asset, $on);
            if ($final >= 0.01) {
                $entry = $this->ledger->post([
                    'entry_date' => $on,
                    'description' => "Depreciation to disposal: {$asset->tag} {$asset->name}",
                    'source' => $asset, 'source_event' => 'final_depreciation', 'type' => 'auto',
                ], [
                    ['account_id' => Account::system('depreciation')->id, 'cost_centre_id' => $this->centreFor($asset), 'debit' => $final],
                    ['account_id' => Account::system('accumulated_depreciation')->id, 'credit' => $final],
                ], $by);
                DepreciationCharge::create(['fixed_asset_id' => $asset->id, 'journal_entry_id' => $entry->id, 'period_end' => $on, 'amount' => $final]);
            }

            $cost = (float) $asset->cost;
            $accumulated = $asset->accumulatedDepreciation();
            $gain = round($proceeds - ($cost - $accumulated), 2);

            $lines = [];
            if ($accumulated > 0) {
                $lines[] = ['account_id' => Account::system('accumulated_depreciation')->id, 'debit' => $accumulated];
            }
            if ($proceeds > 0) {
                $lines[] = ['account_id' => $into->account_id, 'debit' => $proceeds];
            }
            $lines[] = ['account_id' => Account::system('fixed_assets')->id, 'credit' => $cost];
            if (abs($gain) >= 0.01) {
                $lines[] = ['account_id' => Account::system('disposal_gain')->id, 'cost_centre_id' => $this->centreFor($asset)]
                    + ($gain > 0 ? ['credit' => $gain] : ['debit' => -$gain]);
            }

            $sold = $proceeds > 0;
            $entry = $this->ledger->post([
                'entry_date' => $on,
                'description' => ($sold ? 'Sale of asset: ' : 'Asset written off: ') . "{$asset->tag} {$asset->name}" . ($reason ? " ({$reason})" : ''),
                'source' => $asset, 'source_event' => 'disposed', 'type' => 'auto',
            ], $lines, $by);

            $asset->forceFill([
                'status' => $sold ? FixedAsset::DISPOSED : FixedAsset::WRITTEN_OFF,
                'disposed_on' => $on, 'disposal_proceeds' => $proceeds, 'disposal_reason' => $reason,
                'disposal_journal_entry_id' => $entry->id,
            ])->saveQuietly();
            FinanceAuditLog::record('asset.disposed', "{$asset->tag} {$asset->name}: " . ($sold ? 'sold for ZMW ' . number_format($proceeds, 2) : 'written off') . ', ' . ($gain >= 0 ? 'gain' : 'loss') . ' ZMW ' . number_format(abs($gain), 2), $asset);

            return $asset->fresh();
        });
    }

    /** Totals of the register against ledger accounts 1500 and 1510. */
    public function reconcile(?CarbonInterface $on = null): array
    {
        $on ??= now();
        $assets = FixedAsset::active()->get();
        $registerCost = round($assets->sum(fn ($a) => (float) $a->cost), 2);
        $registerDep = round($assets->sum(fn ($a) => $a->accumulatedDepreciation()), 2);
        $ledgerCost = $this->ledger->balance(Account::system('fixed_assets'), $on);
        $ledgerDep = -$this->ledger->balance(Account::system('accumulated_depreciation'), $on);

        return [
            'register_cost' => $registerCost, 'ledger_cost' => $ledgerCost, 'cost_difference' => round($ledgerCost - $registerCost, 2),
            'register_depreciation' => $registerDep, 'ledger_depreciation' => $ledgerDep, 'depreciation_difference' => round($ledgerDep - $registerDep, 2),
            'register_nbv' => round($registerCost - $registerDep, 2),
            'last_run' => DepreciationRun::max('period_end'),
        ];
    }

    private function postAcquisition(FixedAsset $asset, ?User $by)
    {
        $cost = (float) $asset->cost;
        $fixed = Account::system('fixed_assets')->id;

        return match ($asset->acquisition_source) {
            'bank' => $this->ledger->post([
                'entry_date' => $asset->acquired_on, 'description' => "Asset purchased: {$asset->tag} {$asset->name}",
                'source' => $asset, 'source_event' => 'acquired', 'type' => 'auto',
            ], [
                ['account_id' => $fixed, 'cost_centre_id' => $asset->cost_centre_id, 'debit' => $cost],
                ['account_id' => BankAccount::findOrFail($asset->bank_account_id)->account_id, 'credit' => $cost],
            ], $by),
            'payables' => $this->ledger->post([
                'entry_date' => $asset->acquired_on, 'description' => "Asset bought on credit: {$asset->tag} {$asset->name}" . ($asset->supplier ? " from {$asset->supplier}" : ''),
                'source' => $asset, 'source_event' => 'acquired', 'type' => 'auto',
            ], [
                ['account_id' => $fixed, 'cost_centre_id' => $asset->cost_centre_id, 'debit' => $cost],
                ['account_id' => Account::system('payables')->id, 'credit' => $cost],
            ], $by),
            'opening' => $this->ledger->post([
                'entry_date' => $asset->opening_date, 'description' => "Opening balance: {$asset->tag} {$asset->name}",
                'source' => $asset, 'source_event' => 'acquired', 'type' => 'opening',
            ], array_values(array_filter([
                ['account_id' => $fixed, 'debit' => $cost],
                (float) $asset->opening_accumulated_depreciation > 0
                    ? ['account_id' => Account::system('accumulated_depreciation')->id, 'credit' => (float) $asset->opening_accumulated_depreciation]
                    : null,
                $cost - (float) $asset->opening_accumulated_depreciation >= 0.01
                    ? ['account_id' => Account::system('opening_balance')->id, 'credit' => round($cost - (float) $asset->opening_accumulated_depreciation, 2)]
                    : null,
            ])), $by),
            default => null,
        };
    }

    private function centreFor(FixedAsset $asset): ?int
    {
        return $asset->cost_centre_id ?? CostCentre::byCode('ADM')?->id;
    }
}
