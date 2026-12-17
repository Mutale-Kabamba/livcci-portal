<?php

namespace App\Support\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LivCCI's starting chart of accounts and cost centres. Accounts with a system_key are used by
 * automatic postings: they can be renamed but not deleted or given another type.
 * Income accounts marked dues=true are membership income; every other income is non-dues
 * (Strategic Plan target: at least 45% of the budget from non-dues income by 2030).
 */
class DefaultChartOfAccounts
{
    /** [code, name, type, subtype, system_key, is_dues] */
    public const ACCOUNTS = [
        // Assets
        ['1000', 'Cash on hand', 'asset', 'cash', 'cash', false],
        ['1010', 'Bank: current account', 'asset', 'bank', 'bank', false],
        ['1020', 'Lenco collections account', 'asset', 'bank', 'lenco', false],
        ['1100', 'Membership receivables (debtors)', 'asset', 'receivable', 'member_receivables', false],
        ['1110', 'Other receivables', 'asset', 'receivable', 'other_receivables', false],
        ['1200', 'Prepayments', 'asset', 'prepayment', null, false],
        ['1500', 'Property, furniture & equipment', 'asset', 'fixed_asset', 'fixed_assets', false],
        ['1510', 'Accumulated depreciation', 'asset', 'contra_asset', 'accumulated_depreciation', false],

        // Liabilities
        ['2000', 'Accounts payable (creditors)', 'liability', 'payable', 'payables', false],
        ['2100', 'Accrued expenses', 'liability', 'accrual', null, false],
        ['2200', 'Member & customer credits (paid in advance)', 'liability', 'deferred_income', 'member_credits', false],
        ['2300', 'Statutory deductions payable (PAYE, NAPSA)', 'liability', 'payable', null, false],
        ['2400', 'Restricted grant funds received', 'liability', 'deferred_income', 'grant_funds', false],

        // Equity (funds)
        ['3000', 'Accumulated fund', 'equity', 'fund', 'accumulated_fund', false],
        ['3100', 'Opening balance equity', 'equity', 'fund', 'opening_balance', false],

        // Income: dues
        ['4000', 'Membership subscriptions', 'income', 'dues', 'subscription_income', true],
        ['4010', 'Registration fees', 'income', 'dues', 'registration_income', true],
        ['4020', 'Reinstatement fees', 'income', 'dues', 'reinstatement_income', true],
        // Income: non-dues
        ['4100', 'Event income: tickets & registrations', 'income', 'events', 'event_income', false],
        ['4110', 'Event sponsorship & exhibitor fees', 'income', 'events', 'event_sponsorship', false],
        ['4120', 'Ticket printing fees', 'income', 'events', 'print_fee_income', false],
        ['4200', 'Business development services (BDS) fees', 'income', 'bds', 'bds_income', false],
        ['4300', 'Grant income', 'income', 'grants', 'grant_income', false],
        ['4310', 'Grant administration fee recovery', 'income', 'grants', 'grant_admin_fee', false],
        ['4400', 'Advertising & publications', 'income', 'other', null, false],
        ['4900', 'Interest & other income', 'income', 'other', 'other_income', false],
        ['4920', 'Gain / (loss) on disposal of assets', 'income', 'disposal', 'disposal_gain', false],

        // Expenditure
        ['5000', 'Salaries & wages', 'expense', 'staff', null, false],
        ['5010', 'Statutory contributions (NAPSA, NHIMA, WCFCB)', 'expense', 'staff', null, false],
        ['5100', 'Rent & utilities', 'expense', 'premises', null, false],
        ['5200', 'Office & administration', 'expense', 'admin', null, false],
        ['5300', 'Communication & internet', 'expense', 'admin', null, false],
        ['5400', 'Travel & transport', 'expense', 'admin', null, false],
        ['5500', 'Event costs', 'expense', 'events', null, false],
        ['5600', 'Bank & payment charges', 'expense', 'finance', 'bank_charges', false],
        ['5700', 'Audit & professional fees', 'expense', 'governance', null, false],
        ['5800', 'Board, AGM & governance meetings', 'expense', 'governance', null, false],
        ['5850', 'Marketing & publicity', 'expense', 'admin', null, false],
        ['5900', 'Depreciation', 'expense', 'depreciation', 'depreciation', false],
        ['5950', 'Grant project expenditure', 'expense', 'grants', null, false],
        ['5960', 'Bad debts: subscriptions written off', 'expense', 'finance', 'bad_debts', false],
        ['5990', 'Other expenses', 'expense', 'other', null, false],
    ];

    /** [code, name, kind] */
    public const COST_CENTRES = [
        ['ADM', 'Administration & secretariat', 'general'],
        ['MEM', 'Membership', 'general'],
        ['EVT', 'Events (general)', 'event'],
        ['BDS', 'Business development services', 'bds'],
        ['ADV', 'Advocacy & policy', 'general'],
    ];

    /** Insert the defaults that are missing. Safe to run more than once. */
    public static function install(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $now = now();

        foreach (self::ACCOUNTS as $i => [$code, $name, $type, $subtype, $key, $dues]) {
            $exists = DB::table('accounts')->where('code', $code)
                ->when($key, fn ($q) => $q->orWhere('system_key', $key))
                ->exists();
            if (! $exists) {
                DB::table('accounts')->insert([
                    'code' => $code, 'name' => $name, 'type' => $type, 'subtype' => $subtype, 'system_key' => $key,
                    'is_dues' => $dues, 'is_active' => true, 'sort' => $i, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        foreach (self::COST_CENTRES as [$code, $name, $kind]) {
            if (! DB::table('cost_centres')->where('code', $code)->exists()) {
                DB::table('cost_centres')->insert([
                    'code' => $code, 'name' => $name, 'kind' => $kind, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }
}
