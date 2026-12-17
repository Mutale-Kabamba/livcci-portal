<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\Budget;
use App\Models\ChamberEvent;
use App\Models\CostCentre;
use App\Models\EventOrder;
use App\Models\SalesInvoice;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/** Event P&L statements and the non-dues revenue (financial sustainability) tracker. */
class RevenueReportService
{
    public const STREAMS = [
        'events' => 'Events (tickets, sponsorship, print fees)',
        'bds' => 'Business development services',
        'grants' => 'Grants & admin fee recovery',
        'other' => 'Advertising & other income',
    ];

    /** Default path to the Strategic Plan's 45% by 2030; the Treasurer can change each year's target. */
    public const DEFAULT_TARGETS = [2027 => 0.30, 2028 => 0.35, 2029 => 0.40, 2030 => 0.45];

    public function __construct(private BudgetService $budgets)
    {
    }

    /**
     * Income and costs of one event against the event's budget lines (current budget of the event's year).
     *
     * @return array{centre: CostCentre, rows: array, income: array, expense: array, surplus: array, tickets: array, sponsorship_due: float}
     */
    public function eventPnl(ChamberEvent $event): array
    {
        $centre = CostCentre::forEvent($event);
        $year = ($event->startsAt() ?? now())->year;
        $budget = Budget::currentFor($year);

        $actuals = collect($this->budgets->actualsByAccountAndCentre(Carbon::create(2000, 1, 1), Carbon::create(2100, 12, 31), $centre->id))
            ->groupBy('account_id')->map(fn ($r) => round($r->sum('amount'), 2));
        $budgeted = $budget ? $budget->lines()->where('cost_centre_id', $centre->id)->get()->groupBy('account_id')->map(fn ($g) => round((float) $g->sum('amount'), 2)) : collect();

        $rows = [];
        $totals = ['income' => ['budget' => 0.0, 'actual' => 0.0], 'expense' => ['budget' => 0.0, 'actual' => 0.0]];
        foreach (Account::whereIn('id', $actuals->keys()->merge($budgeted->keys())->unique())->whereIn('type', ['income', 'expense'])->orderBy('code')->get() as $account) {
            $b = (float) $budgeted->get($account->id, 0);
            $a = (float) $actuals->get($account->id, 0);
            $rows[] = ['account' => $account, 'budget' => $b, 'actual' => $a,
                'variance' => round($account->type === 'income' ? $a - $b : $b - $a, 2)];
            $totals[$account->type]['budget'] += $b;
            $totals[$account->type]['actual'] += $a;
        }

        $orders = EventOrder::where('chamber_event_id', $event->id);
        $tickets = [
            'paid_orders' => (clone $orders)->where('status', EventOrder::STATUS_PAID)->count(),
            'free_orders' => (clone $orders)->where('status', EventOrder::STATUS_FREE)->count(),
            'refunded_orders' => (clone $orders)->where('status', EventOrder::STATUS_REFUNDED)->count(),
            'unpaid' => round((float) (clone $orders)->where('status', EventOrder::STATUS_PENDING)->sum('total'), 2),
        ];

        return [
            'centre' => $centre,
            'budget' => $budget,
            'rows' => $rows,
            'income' => array_map(fn ($v) => round($v, 2), $totals['income']),
            'expense' => array_map(fn ($v) => round($v, 2), $totals['expense']),
            'surplus' => [
                'budget' => round($totals['income']['budget'] - $totals['expense']['budget'], 2),
                'actual' => round($totals['income']['actual'] - $totals['expense']['actual'], 2),
            ],
            'tickets' => $tickets,
            'sponsorship_due' => round((float) SalesInvoice::where('chamber_event_id', $event->id)
                ->whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])->selectRaw('COALESCE(SUM(total - amount_paid), 0) as due')->value('due'), 2),
        ];
    }

    public static function target(int $year): ?float
    {
        $value = Setting::get("finance.non_dues_target.{$year}");

        return $value !== null ? (float) $value : (self::DEFAULT_TARGETS[$year] ?? null);
    }

    public static function streamOf(Account $account): string
    {
        return match (true) {
            $account->is_dues => 'dues',
            $account->subtype === 'events' => 'events',
            $account->subtype === 'bds' => 'bds',
            $account->subtype === 'grants' => 'grants',
            default => 'other',
        };
    }

    /**
     * Per year: actual income by stream, non-dues share, the budgeted share and the target.
     *
     * @return array<int, array{year: int, dues: float, streams: array<string, float>, non_dues: float, income: float, share: ?float, budget_share: ?float, target: ?float}>
     */
    public function nonDuesTracker(int $from, int $to): array
    {
        $accounts = Account::where('type', 'income')->get()->keyBy('id');
        $out = [];

        for ($year = $from; $year <= $to; $year++) {
            $streams = array_fill_keys(array_keys(self::STREAMS), 0.0);
            $dues = 0.0;
            foreach ($this->budgets->actualsByAccountAndCentre(Carbon::create($year, 1, 1), Carbon::create($year, 12, 31)) as $row) {
                $account = $accounts->get($row['account_id']);
                // A one-off gain on selling an asset is not revenue the Chamber earns.
                if (! $account || $account->subtype === 'disposal') {
                    continue;
                }
                $stream = self::streamOf($account);
                if ($stream === 'dues') {
                    $dues += $row['amount'];
                } else {
                    $streams[$stream] += $row['amount'];
                }
            }
            $nonDues = array_sum($streams);
            $income = $dues + $nonDues;
            $budget = Budget::currentFor($year);

            $out[$year] = [
                'year' => $year,
                'dues' => round($dues, 2),
                'streams' => array_map(fn ($v) => round($v, 2), $streams),
                'non_dues' => round($nonDues, 2),
                'income' => round($income, 2),
                'share' => $income > 0 ? round($nonDues / $income, 4) : null,
                'budget_share' => $budget ? $this->budgets->totals($budget)['non_dues_share'] : null,
                'target' => self::target($year),
            ];
        }

        return $out;
    }
}
