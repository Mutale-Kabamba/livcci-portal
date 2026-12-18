<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BoardMember;
use App\Models\Budget;
use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\CostCentre;
use App\Models\Customer;
use App\Models\EventOrder;
use App\Models\EventTicket;
use App\Models\EventTicketType;
use App\Models\FinancialYear;
use App\Models\Grant;
use App\Models\Invoice;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Models\Payee;
use App\Models\SalesInvoice;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TreasurerReport;
use App\Models\User;
use App\Services\BusinessVerificationService;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventPaymentService;
use App\Services\Finance\BankReconciliationService;
use App\Services\Finance\BudgetService;
use App\Services\Finance\FixedAssetService;
use App\Services\Finance\GrantService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\PaymentVoucherService;
use App\Services\Finance\SalesInvoiceService;
use App\Services\Finance\YearEndService;
use App\Services\InvoiceService;
use App\Services\MembershipStandingService;
use App\Services\PaymentSettlementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A normal year of Chamber operations, run through the portal's own services so every invoice, payment,
 * ticket, voucher and bank statement reaches the books the way it would in real use.
 *
 * FY 2025 is the prior year (members join, the office runs, the year is closed and audited);
 * FY 2026 is the year being simulated, up to SIM_END: renewals, 11 new members, 1 honorary member,
 * 7 workshops, 3 events (AGM, MSME EXPO, business cruise), BDS work, a donor grant, budgets,
 * monthly bank reconciliations and depreciation.
 *
 *   php artisan migrate:fresh && php artisan db:seed --class=SimulatedYearSeeder
 */
class SimulatedYearSeeder extends Seeder
{
    public const MEMBER_PASSWORD = 'Member@2026';
    public const STAFF_PASSWORD = 'Staff@2026';
    private const SIM_END = '2026-12-18 12:00';

    private User $secretariat;
    private User $treasurer;
    /** @var array<int, int> board member ids who sign cheques */
    private array $signatories = [];
    private BankAccount $bank;
    private BankAccount $cash;
    private BankAccount $lenco;
    /** @var array<string, User> */
    private array $owners = [];
    /** @var array<string, int> company => profile id */
    private array $profiles = [];
    /** @var array<string, Payee> */
    private array $payees = [];
    /** @var array<int, array{0: Carbon, 1: int, 2: string, 3: Closure}> */
    private array $agenda = [];
    private int $seq = 0;
    private array $failures = [];
    private array $events = [];
    private ?int $grantId = null;
    private int $guestNo = 0;

    public function run(): void
    {
        mt_srand(2026);
        config(['mail.default' => 'array']);

        $this->at('2024-12-20 09:00');
        $this->call(ChamberContentSeeder::class);
        $this->staff();
        $this->setup();

        $this->planMembers();
        $this->planOffice2025();
        $this->planOffice2026();
        $this->planBudgetsAndYearEnd();
        $this->planGrant();
        $this->planWorkshops();
        $this->planEvents();
        $this->planBds();
        $this->planAssets();
        $this->planMonthEnds();

        $end = Carbon::parse(self::SIM_END);
        $sort = fn (array $q) => collect($q)->sortBy(fn ($a) => sprintf('%012d-%08d', $a[0]->getTimestamp(), $a[1]))->values()->all();
        $queue = $sort($this->agenda);
        $this->agenda = [];
        $done = 0;
        while ($queue) {
            [$when, , $label, $action] = array_shift($queue);
            if ($when->gt($end)) {
                continue;
            }
            $this->at($when);
            try {
                $action();
            } catch (\Throwable $e) {
                $this->failures[] = $when->format('Y-m-d') . " {$label}: " . Str::limit($e->getMessage(), 300);
            }
            if ($this->agenda) { // steps planned while running (e.g. a receipt a few weeks after an invoice)
                $queue = $sort(array_merge($queue, $this->agenda));
                $this->agenda = [];
            }
            if (++$done % 250 === 0) {
                $this->command?->info("  {$when->format('d M Y')} · {$done} steps, " . count($queue) . ' to go');
            }
        }

        $this->at($end);
        $this->call(UpcomingActivitiesSeeder::class); // the 2027 calendar and open opportunities
        file_put_contents(storage_path('logs/simulated-year.log'), "Simulated year run " . date('c') . "\n" . implode("\n", $this->failures) . "\n");
        $this->command?->info('Done. ' . count($this->failures) . ' step(s) failed (see storage/logs/simulated-year.log).');
        foreach ($this->failures as $f) {
            $this->command?->warn('  ' . $f);
        }
        Carbon::setTestNow();
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function at(Carbon|string $when): void
    {
        Carbon::setTestNow(Carbon::parse($when));
    }

    private function plan(Carbon|string $when, string $label, Closure $action): void
    {
        $this->agenda[] = [Carbon::parse($when), $this->seq++, $label, $action];
    }

    private function r(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    private function profile(string $company): ?BusinessProfile
    {
        $id = $this->profiles[$company] ?? null;

        return $id ? BusinessProfile::find($id) : null;
    }

    private function account(string $code): int
    {
        return Account::where('code', $code)->value('id');
    }

    private function centre(string $code): ?int
    {
        return CostCentre::byCode($code)?->id;
    }

    private function person(): string
    {
        $first = ['Mutinta', 'Chipo', 'Mwansa', 'Kondwani', 'Natasha', 'Lubinda', 'Inonge', 'Musonda', 'Thandiwe', 'Chishala',
            'Mapalo', 'Kabanda', 'Nalukui', 'Sepiso', 'Chimuka', 'Luyando', 'Mwaka', 'Twaambo', 'Bupe', 'Kasuba', 'Wila', 'Namwinga'];
        $last = ['Banda', 'Phiri', 'Mwale', 'Tembo', 'Zulu', 'Ngoma', 'Mumba', 'Lungu', 'Sakala', 'Mbewe', 'Simwinga', 'Hamusonde',
            'Mudenda', 'Siyumbwa', 'Lubasi', 'Nyambe', 'Muleya', 'Chibuye', 'Kalaba', 'Moono', 'Namushi', 'Haamaundu'];

        return $first[array_rand($first)] . ' ' . $last[array_rand($last)];
    }

    private function pop(string $name): string
    {
        $path = "proof-payments/{$name}.pdf";
        Storage::disk('public')->put($path, Pdf::loadHTML('<p style="font-family:sans-serif">Proof of payment ' . e($name) . '</p>')->output());

        return $path;
    }

    // ── People and set-up ────────────────────────────────────────

    private function staff(): void
    {
        // Logins kept from the database that was erased (same email and password).
        $keep = env('SIM_STAFF_JSON');
        if ($keep && is_file($keep)) {
            foreach (json_decode(file_get_contents($keep), true) as $row) {
                unset($row['id']);
                if (! DB::table('users')->where('email', $row['email'])->exists()) {
                    DB::table('users')->insert($row);
                }
            }
        }

        $this->secretariat = $this->staffUser('Precious Mwanza', 'secretariat@livcci.test', 'secretariat');
        $this->treasurer = $this->staffUser('Mutale Kabamba', 'treasurer@livcci.test', 'treasurer');
    }

    private function staffUser(string $name, string $email, string $role): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make(self::STAFF_PASSWORD), 'is_admin' => true]);
        $user->forceFill(['role' => $role, 'is_admin' => true, 'email_verified_at' => now()])->save();

        return $user;
    }

    private function setup(): void
    {
        $this->bank = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'bank'))->firstOrFail();
        $this->cash = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'cash'))->firstOrFail();
        $this->lenco = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'lenco'))->firstOrFail();
        $this->bank->update(['bank_name' => 'Zambia National Commercial Bank', 'account_number' => '0123456789012', 'branch' => 'Livingstone Main Branch']);

        foreach (['president', 'treasurer', 'vice_president_admin'] as $position) {
            $member = BoardMember::where('position', $position)->first();
            $member?->update(['is_bank_signatory' => true] + ($position === 'treasurer' ? ['user_id' => $this->treasurer->id] : []));
            if ($member) {
                $this->signatories[] = $member->id;
            }
        }

        Setting::put('finance.non_dues_target.2025', 0.20);
        Setting::put('finance.non_dues_target.2026', 0.25);

        $payees = [
            'staff' => ['Precious Mwanza', 'staff', '5000'],
            'napsa' => ['NAPSA', 'other', '5010'],
            'rent' => ['Mosi Properties Ltd', 'supplier', '5100'],
            'internet' => ['FallsNet Internet Services', 'supplier', '5300'],
            'stationers' => ['Livingstone Stationers', 'supplier', '5200'],
            'auditor' => ['Mosi & Partners Chartered Accountants', 'supplier', '5700'],
            'events_hire' => ['Southern Events Hire', 'supplier', '5500'],
            'showgrounds' => ['Livingstone Showgrounds Committee', 'supplier', '5500'],
            'security' => ['Zambezi Security Services', 'supplier', '5500'],
            'radio' => ['Falls Community Radio', 'supplier', '5850'],
            'coach' => ['Dr Naomi Hakoma (business coach)', 'supplier', '5950'],
            'safework' => ['SafeWork Training Services', 'supplier', '5500'],
            'hospitality' => ['Hospitality Skills Trainers', 'supplier', '5500'],
            'digital' => ['Falls Digital Academy', 'supplier', '5500'],
            'vp_admin' => ['Dickson Mwika', 'board', '5400'],
        ];
        foreach ($payees as $key => [$name, $kind, $code]) {
            $this->payees[$key] = Payee::create(['name' => $name, 'kind' => $kind, 'default_account_id' => $this->account($code), 'is_active' => true]);
        }
    }

    /** A payee for a member business the Chamber buys from. */
    private function memberPayee(string $company, string $code): Payee
    {
        return $this->payees[$company] ??= Payee::create(['name' => $company, 'kind' => 'supplier', 'default_account_id' => $this->account($code), 'is_active' => true]);
    }

    // ── Members ──────────────────────────────────────────────────

    /**
     * 50 businesses on 44 logins. Payment pattern for 2026: prompt (Jan–Mar), late (Apr–Jun),
     * part (half), none, arrears (owing since 2025, nothing in 2026); new / newpart (joined in 2026).
     */
    private function members(): array
    {
        $o = [
            'chanda' => 'Chanda Mwape', 'mwiinga' => 'Hilda Mwiinga', 'patel' => 'Rakesh Patel', 'phiri' => 'Ireen Phiri',
            'sakala' => 'Moses Sakala', 'mulenga' => 'Joseph Mulenga', 'hamaundu' => 'Beatrice Hamaundu', 'nyirenda' => 'Peter Nyirenda',
            'tembo' => 'Agnes Tembo', 'siame' => 'Daniel Siame', 'mumba' => 'Chilufya Mumba', 'moonga' => 'Elias Moonga',
            'chileshe' => 'Mary Chileshe', 'zulu' => 'Andrew Zulu', 'banda' => 'Charity Banda', 'lungu' => 'Brian Lungu',
            'mwale' => 'Grace Mwale', 'kabwe' => 'Francis Kabwe', 'inambao' => 'Simasiku Inambao', 'ngoma' => 'Tiza Ngoma',
            'daka' => 'Lackson Daka', 'mukelabai' => 'Namakau Mukelabai', 'chikwanda' => 'Gift Chikwanda', 'nkhoma' => 'Ruth Nkhoma',
            'sitali' => 'Mwangala Sitali', 'nalwamba' => 'Nchimunya Nalwamba', 'kapata' => 'Emmanuel Kapata', 'mbewe' => 'Patrick Mbewe',
            'munsaka' => 'Loveness Munsaka', 'kasonde' => 'Chola Kasonde', 'chibwe' => 'Musonda Chibwe', 'malambo' => 'Bridget Malambo',
            'mutinta' => 'Grace Mutinta', 'siamwiza' => 'Joseph Siamwiza', 'nawa' => 'Esther Nawa', 'kunda' => 'Taonga Kunda',
            'liswaniso' => 'Ruth Liswaniso', 'hamoonga' => 'Kelvin Hamoonga', 'chisanga' => 'Mercy Chisanga', 'mwiya' => 'Lillian Mwiya',
            'hamweemba' => 'Kennedy Hamweemba', 'mweemba' => 'Prisca Mweemba', 'siwale' => 'Oscar Siwale', 'muyunda' => 'Agnes Muyunda',
        ];
        $T = 'Tourism & Hospitality'; $TR = 'Trade & Commerce'; $F = 'Financial Services'; $C = 'Construction & Engineering';
        $A = 'Agriculture & Manufacturing'; $IT = 'IT & Creative Media'; $CO = 'Cooperatives & Social Enterprise';

        $rows = [
            // company, sector, activities, tier, employees, owner, joined, pattern
            ['Zambezi Riverside Hotel & Spa', $T, ['Lodges & Hotels'], 'tier-3', 120, 'chanda', '2025-02-10', 'prompt'],
            ['Riverside Safaris & Tours', $T, ['Tour Operators'], 'tier-3', 55, 'chanda', '2025-02-10', 'prompt'],
            ['Southern Grain Millers Ltd', $A, ['Food Processing'], 'tier-3', 85, 'mwiinga', '2025-02-14', 'prompt'],
            ['Livingstone Building Supplies Ltd', $TR, ['Wholesalers', 'Distribution'], 'tier-3', 60, 'patel', '2025-03-03', 'prompt'],
            ['Victoria Falls Microfinance Ltd', $F, ['Micro-finance'], 'tier-3', 70, 'phiri', '2025-02-20', 'prompt'],
            ['Musi Construction & Civil Works', $C, ['Civil Engineering', 'Building Contractors'], 'tier-3', 95, 'sakala', '2025-04-08', 'prompt'],

            ['Riverside Fresh Produce Farm', $A, ['Commercial Farming'], 'tier-2', 24, 'chanda', '2025-06-16', 'prompt'],
            ['Mulenga Electrical Contractors', $C, ['Electrical Installations'], 'tier-2', 18, 'mulenga', '2025-03-12', 'prompt'],
            ['Mulenga Hardware Store', $TR, ['Retailers'], 'tier-2', 12, 'mulenga', '2025-08-04', 'prompt'],
            ['Mulenga Plumbing & Sanitation', $C, ['Plumbing & Sanitation'], 'tier-2', 14, 'mulenga', '2026-03-09', 'new'],
            ['Falls Lodge & Conference Centre', $T, ['Lodges & Hotels'], 'tier-2', 38, 'hamaundu', '2025-02-25', 'prompt'],
            ['Livingstone Tours & Travel', $T, ['Travel Agencies', 'Tour Operators'], 'tier-2', 16, 'nyirenda', '2025-03-18', 'late'],
            ['Kabompo Street Bakery', $A, ['Food Processing'], 'tier-2', 22, 'tembo', '2025-05-06', 'prompt'],
            ['Southern Insurance Brokers', $F, ['Insurance Brokers'], 'tier-2', 15, 'siame', '2025-03-25', 'prompt'],
            ['Zambezi IT Solutions', $IT, ['Software Development', 'IT Support & Networking'], 'tier-2', 13, 'mumba', '2025-04-22', 'prompt'],
            ['Maramba Poultry Farm', $A, ['Livestock & Poultry'], 'tier-2', 30, 'moonga', '2025-05-19', 'late'],
            ['Mukuni Wholesale & Distribution', $TR, ['Wholesalers', 'Distribution'], 'tier-2', 26, 'chileshe', '2025-06-03', 'prompt'],
            ['Livingstone Cross-border Freight', $TR, ['Cross-border Trade'], 'tier-2', 20, 'zulu', '2026-02-16', 'new'],

            ['Sinde Guest House', $T, ['Guest Houses'], 'tier-1', 6, 'banda', '2025-04-14', 'late'],
            ['Banda Curios & Crafts', $CO, ['Artisan & Wood Carvers'], 'tier-1', 4, 'banda', '2025-09-15', 'prompt'],
            ['Mosi Print & Design', $IT, ['Graphic Design'], 'tier-1', 5, 'lungu', '2025-03-27', 'prompt'],
            ['Lungu Photography Studio', $IT, ['Photography & Video'], 'tier-1', 2, 'lungu', '2026-04-13', 'new'],
            ['Kalomo Road Pharmacy', $TR, ['Retailers'], 'tier-1', 7, 'mwale', '2025-05-12', 'prompt'],
            ['Zambezi Sunset Cruises', $T, ['Tour Operators'], 'tier-1', 9, 'kabwe', '2025-03-06', 'prompt'],
            ['Mwandi Agro-Dealers', $A, ['Agro-Dealers'], 'tier-1', 5, 'inambao', '2025-09-22', 'arrears'],
            ['Livingstone Mobile Money Agents', $F, ['Mobile Money Services'], 'tier-1', 8, 'ngoma', '2025-06-23', 'late'],
            ['Akapelwa Street Grocers', $TR, ['Retailers'], 'tier-1', 6, 'daka', '2025-07-14', 'none'],
            ['Victoria Falls Adventure Rafting', $T, ['Tour Operators'], 'tier-1', 10, 'mukelabai', '2025-04-02', 'prompt'],
            ['Dambwa Welding & Fabrication', $C, ['Building Contractors'], 'tier-1', 7, 'chikwanda', '2025-08-18', 'part'],
            ['Mosi Catering Services', $T, ['Restaurants & Catering'], 'tier-1', 9, 'nkhoma', '2025-05-26', 'partclear'],
            ['Kazungula Cross-Border Traders', $TR, ['Cross-border Trade'], 'tier-1', 4, 'sitali', '2025-10-06', 'none'],
            ['Linda Farm Fresh Eggs', $A, ['Livestock & Poultry'], 'tier-1', 3, 'nalwamba', '2026-05-11', 'new'],
            ['Falls Web Studio', $IT, ['Software Development'], 'tier-1', 3, 'kapata', '2026-06-08', 'new'],
            ['Livingstone Car Hire', $T, ['Car Hire', 'Travel Agencies'], 'tier-1', 8, 'mbewe', '2026-07-20', 'new'],
            ['Mukuni Arts Cooperative', $CO, ['Multi-purpose Cooperatives', 'Artisan & Wood Carvers'], 'tier-1', 10, 'munsaka', '2025-07-28', 'prompt'],
            ['Kasonde Accounting & Tax Services', $F, ['Accounting & Tax'], 'tier-1', 4, 'kasonde', '2025-04-29', 'late'],
            ['Zambezi Electrical Repairs', $C, ['Electrical Installations'], 'tier-1', 5, 'chibwe', '2026-08-17', 'new'],
            ['Riverside Laundry Services', $TR, ['Retailers'], 'tier-1', 6, 'malambo', '2026-09-14', 'newpart'],

            ['Grace Mutinta – Freelance Tour Guide', $T, ['Tour Operators'], 'tier-0', 0, 'mutinta', '2025-05-05', 'prompt'],
            ['Joseph Siamwiza – Graphic Designer', $IT, ['Graphic Design'], 'tier-0', 0, 'siamwiza', '2025-06-09', 'late'],
            ['Esther Nawa – Tailoring & Design', $CO, ['Artisan & Wood Carvers'], 'tier-0', 0, 'nawa', '2025-08-25', 'none'],
            ['Taonga Kunda – IT Consultant', $IT, ['IT Support & Networking'], 'tier-0', 0, 'kunda', '2025-07-07', 'prompt'],
            ['Ruth Liswaniso – Student Entrepreneur', $TR, ['Retailers'], 'tier-0', 0, 'liswaniso', '2025-10-13', 'arrears'],
            ['Kelvin Hamoonga – MC & Event Photographer', $IT, ['Photography & Video'], 'tier-0', 0, 'hamoonga', '2026-10-12', 'newpart'],
            ['Mercy Chisanga – Home Baker', $A, ['Food Processing'], 'tier-0', 0, 'chisanga', '2026-02-09', 'new'],

            ['Livingstone Tourism Operators Association', $CO, ['NGOs'], 'tier-4', 4, 'mwiya', '2025-03-10', 'prompt'],
            ['Southern Province Marketeers Association', $CO, ['Community Based Org (CBO)'], 'tier-4', 3, 'hamweemba', '2025-04-16', 'partclear'],
            ['Livingstone Women in Business Network', $CO, ['NGOs'], 'tier-4', 2, 'mweemba', '2025-05-27', 'prompt'],
            ['Zambezi Youth Enterprise Trust', $CO, ['NGOs'], 'tier-4', 5, 'siwale', '2026-04-20', 'new'],

            ['Agnes Muyunda – Founding President (Honorary)', $CO, ['NGOs'], 'honorary', 0, 'muyunda', '2026-03-28', 'honorary'],
        ];

        return array_map(fn ($r) => array_combine(['company', 'sector', 'activities', 'tier', 'employees', 'owner', 'joined', 'pattern'], $r) + ['owner_name' => $o[$r[5]]], $rows);
    }

    private function planMembers(): void
    {
        $methods = ['Bank Transfer', 'Bank Transfer', 'Mobile Money', 'Bank Transfer', 'Cash', 'Lenco', 'Lenco'];

        foreach ($this->members() as $i => $m) {
            $joined = Carbon::parse($m['joined'])->setTime(9 + $i % 6, 10 + $i % 40);
            $method = $methods[$i % count($methods)];
            $m['index'] = $i;

            $this->plan($joined, "register {$m['company']}", fn () => $this->register($m));

            if ($m['pattern'] === 'honorary') {
                continue;
            }

            $this->plan($joined->copy()->addDays($this->r(1, 4))->setTime(11, 0), "approve {$m['company']}",
                fn () => app(BusinessVerificationService::class)->approve($this->profile($m['company']), $this->secretariat));

            $firstPay = $joined->copy()->addDays($this->r(6, 28))->setTime(10, 30);
            $share = match ($m['pattern']) {
                'arrears' => 0.6,      // paid part of the first invoice in 2025 and nothing since
                'newpart' => null,     // pays the minimum to activate: registration + half the fee
                default => 1.0,
            };
            $this->plan($firstPay, "first payment {$m['company']}", fn () => $this->payOpen($m['company'], $method, $share));

            if (Carbon::parse($m['joined'])->year === 2026) {
                continue;
            }

            // 2026 renewal (opened by the 1 January standing run).
            $when = match ($m['pattern']) {
                'prompt' => Carbon::create(2026, 1, 1)->addDays($this->r(6, 78)),
                'late' => Carbon::create(2026, 4, 1)->addDays($this->r(5, 85)),
                'part', 'partclear' => Carbon::create(2026, 2, 1)->addDays($this->r(5, 100)),
                default => null,
            };
            if ($when) {
                $this->plan($when->setTime(10, 15), "2026 renewal {$m['company']}",
                    fn () => $this->payOpen($m['company'], $method, in_array($m['pattern'], ['part', 'partclear'], true) ? 0.5 : 1.0));
            }
            if ($m['pattern'] === 'partclear') { // clears the rest within the 90-day reinstatement window
                $this->plan(Carbon::create(2026, 6, 10)->addDays($this->r(0, 40))->setTime(10, 20), "2026 balance {$m['company']}",
                    fn () => $this->payOpen($m['company'], $method, 1.0));
            }
        }

        // Board meeting: subscriptions owed since 2025 by members terminated more than 90 days ago are written off.
        $this->plan('2026-11-26 15:00', 'write off arrears', function () {
            $arrears = app(\App\Services\Finance\ArrearsService::class);
            foreach (['Mwandi Agro-Dealers', 'Ruth Liswaniso – Student Entrepreneur'] as $company) {
                $profile = $this->profile($company);
                if ($arrears->canWriteOff($profile)) {
                    $arrears->writeOff($profile, 'BR/2026/11/05', '2026-11-26', $this->treasurer);
                }
            }
        });

        // The rest of the minimum-only payers' fees, and one advance payment for 2027.
        $this->plan('2026-11-24 10:00', 'balance Riverside Laundry', fn () => $this->payOpen('Riverside Laundry Services', 'Mobile Money', 1.0));
        $this->plan('2026-12-10 10:00', '2027 advance Zambezi Riverside', function () {
            $profile = $this->profile('Zambezi Riverside Hotel & Spa');
            $payment = app(PaymentSettlementService::class)->submitManualPayment($profile, null, 2700, 'Bank Transfer', 'ZRH-2027-SUB', now()->toDateString(), $this->pop('zrh-2027'));
            app(PaymentSettlementService::class)->settleVerifiedPayment($payment, true, $this->secretariat->id, 'Bank Transfer');
        });

        // Standing rules: the daily job, run here on the 1st of each month (it opens renewals on 1 January).
        for ($d = Carbon::create(2025, 2, 1); $d->lte(Carbon::parse(self::SIM_END)); $d->addMonth()) {
            $this->plan($d->copy()->setTime(6, 0), 'standing run', fn () => app(MembershipStandingService::class)->run(now()));
        }
    }

    private function register(array $m): void
    {
        $user = $this->owners[$m['owner']] ??= tap(User::create([
            'name' => $m['owner_name'],
            'email' => Str::slug($m['owner_name'], '.') . '@example.com',
            'password' => Hash::make(self::MEMBER_PASSWORD),
        ]), fn (User $u) => $u->forceFill(['role' => 'member', 'email_verified_at' => now()])->save());

        $tier = MembershipTier::where('code', $m['tier'])->firstOrFail();
        $honorary = $m['tier'] === 'honorary';
        $valid = config('industries.sectors.' . $m['sector'], []);
        $activities = array_values(array_intersect($m['activities'], $valid)) ?: array_slice($valid, 0, 1);
        $slug = Str::slug(Str::before($m['company'], ' –'));
        $annualFee = $honorary ? 0.0 : $tier->firstYearFee();
        $registrationFee = $honorary ? 0.0 : app(\App\Services\ChamberContentService::class)->registrationFee();

        $profile = BusinessProfile::create([
            'user_id' => $user->id,
            'company_name' => $m['company'],
            'industry_sector' => $m['sector'],
            'member_type' => $tier->class_label,
            'member_category' => $tier->option_label,
            'business_activities' => $activities,
            'short_description' => $this->describe($m),
            'contact_email' => "{$slug}@example.com",
            'phone' => '+26097' . str_pad((string) (1000000 + $m['index'] * 7919), 7, '0', STR_PAD_LEFT),
            'address' => ['Mosi-oa-Tunya Road', 'Akapelwa Street', 'Mutelo Street', 'Kabompo Road', 'Industrial Area', 'Dambwa North', 'Maramba'][$m['index'] % 7] . ', Livingstone',
            'owner_director_name' => $m['owner_name'],
            'owner_director_phone' => '+26096' . str_pad((string) (2000000 + $m['index'] * 6151), 7, '0', STR_PAD_LEFT),
            'tpin' => (string) (1000000000 + $m['index'] * 104729),
            'contact_role' => 'Owner',
            'registration_category' => $m['employees'] >= 51 ? 'company' : 'micro',
            'number_of_employees' => $m['employees'],
            'annual_fee' => $annualFee,
            'registration_fee' => $registrationFee,
            'membership_tier_id' => $tier->id,
            'membership_class' => $tier->class,
            'standing' => $honorary ? BusinessProfile::STANDING_HONORARY : BusinessProfile::STANDING_PENDING,
            'total_paid' => 0,
            'is_active' => false,
            'status' => 'pending',
        ]);
        $this->profiles[$m['company']] = $profile->id;

        if ($honorary) {
            // Conferred by the AGM: no fees, listed once the Secretariat approves the record.
            app(BusinessVerificationService::class)->approve($profile, $this->secretariat);
            app(MembershipStandingService::class)->refresh($profile);

            return;
        }

        $invoice = Invoice::create([
            'profile_id' => $profile->id,
            'amount' => $annualFee + $registrationFee,
            'status' => 'Unpaid',
            'invoice_number' => app(InvoiceService::class)->nextInvoiceNumber(),
            'due_date' => now()->addDays(30)->toDateString(),
        ]);
        MembershipSubscription::openFor($profile, (int) now()->year, $invoice, $annualFee);

        $pdf = Pdf::loadView('pdfs.premium-invoice', [
            'profile' => $profile->fresh(), 'invoiceNumber' => $invoice->invoice_number, 'invoiceDate' => now(),
            'annualFee' => $annualFee, 'registrationFee' => $registrationFee, 'minimumToActivate' => $registrationFee + $annualFee * 0.5,
        ])->setPaper('a4');
        $path = "invoices/profile-{$profile->id}-" . now()->format('YmdHis') . '.pdf';
        Storage::disk('public')->put($path, $pdf->output());
        $profile->update(['invoice_pdf_path' => $path]);
    }

    private function describe(array $m): string
    {
        $name = Str::before($m['company'], ' –');

        return match ($m['tier']) {
            'tier-0' => "{$m['owner_name']} works independently in Livingstone: " . strtolower(implode(', ', $m['activities'])) . '.',
            'tier-4' => "{$name} brings together its members to promote their interests and partner with the Chamber on advocacy and projects.",
            'honorary' => 'Founding President of the Chamber, made an honorary life member by the 2026 Annual General Meeting.',
            default => "{$name} is a Livingstone business in " . strtolower($m['sector']) . ' (' . strtolower(implode(', ', $m['activities'])) . ") employing {$m['employees']} people.",
        };
    }

    /** Pay the member's oldest open invoice: the whole of it, a share, or (null) the minimum to activate. */
    private function payOpen(string $company, string $method, ?float $share): void
    {
        $profile = $this->profile($company);
        $invoice = Invoice::where('profile_id', $profile->id)->whereIn('status', ['Unpaid', 'Partially Paid'])->oldest('id')->first();
        if (! $invoice) {
            return;
        }
        $owed = (float) $invoice->amount - (float) BusinessPayment::where('invoice_id', $invoice->id)->where('status', 'verified')->sum('amount');
        $amount = $share === null
            ? (float) $profile->registration_outstanding + round((float) $profile->annual_fee * 0.5, 2)
            : round($owed * $share / 10) * 10;
        $amount = min(round($amount, 2), round($owed, 2));
        if ($amount <= 0) {
            return;
        }

        $settle = app(PaymentSettlementService::class);
        $date = now()->toDateString();
        $ref = strtoupper(Str::random(3)) . now()->format('md') . $profile->id;

        if ($method === 'Lenco') {
            $payment = BusinessPayment::create([
                'profile_id' => $profile->id, 'invoice_id' => $invoice->id, 'amount' => $amount, 'payment_method' => 'Lenco',
                'gateway' => 'lenco', 'gateway_reference' => "LEN-{$ref}", 'status' => 'pending', 'reference' => "LEN-{$ref}",
                'reference_number' => "LEN-{$ref}", 'payment_date' => $date,
            ]);
            $settle->settleVerifiedPayment($payment, true, null, 'Lenco');

            return;
        }

        $payment = $settle->submitManualPayment($profile, $invoice, $amount, $method, $ref, $date, $this->pop("pop-{$profile->id}-{$ref}"));
        $this->at(now()->addDay()->setTime(9, 30)); // the Secretariat checks the proof the next morning
        $settle->settleVerifiedPayment($payment, true, $this->secretariat->id, $method);
    }

    // ── Office running costs ─────────────────────────────────────

    /** Prepare, approve and pay a voucher (two signatories), like the Treasurer would. */
    private function voucher(string $date, Payee $payee, string $description, array $lines, string $from = 'bank', string $method = 'eft', ?string $board = null): void
    {
        $this->plan(Carbon::parse($date)->setTime(9, 0), "voucher {$description}", fn () => $this->payVoucher($date, $payee, $description, $lines, $from, $method, $board));
    }

    private function payVoucher(string $date, Payee $payee, string $description, array $lines, string $from, string $method, ?string $board): void
    {
        {
            $pv = app(PaymentVoucherService::class);
            $bank = $from === 'cash' ? $this->cash : $this->bank;
            $voucher = $pv->saveDraft([
                'voucher_date' => $date, 'payee_id' => $payee->id, 'bank_account_id' => $bank->id,
                'description' => $description, 'payee_invoice_ref' => 'INV-' . Carbon::parse($date)->format('ymd') . '-' . $payee->id,
                'board_resolution_ref' => $board,
            ], array_map(fn ($l) => ['account_id' => $this->account($l[0]), 'amount' => $l[1], 'cost_centre_id' => $l[2] ?? null, 'description' => $l[3] ?? $description], $lines), null, $this->secretariat);

            $this->at(Carbon::parse($date)->setTime(14, 0));
            $pv->approve($voucher, $this->treasurer);

            $signers = $this->signatories;
            shuffle($signers);
            $this->at(Carbon::parse($date)->setTime(16, 0));
            $pv->release($voucher->fresh(), [
                'payment_method' => $from === 'cash' ? 'cash' : $method,
                'payment_reference' => $from === 'cash' ? null : ($method === 'cheque' ? (string) $this->r(100200, 100999) : 'EFT' . $this->r(10000, 99999)),
                'paid_on' => $date,
                'signatory_one_id' => $signers[0],
                'signatory_two_id' => $signers[1],
            ], $this->treasurer);
        }
    }

    private function journal(string $date, string $description, array $lines, string $type = 'manual'): void
    {
        $this->plan(Carbon::parse($date)->setTime(15, 0), "journal {$description}", fn () => app(LedgerService::class)->post(
            ['entry_date' => $date, 'description' => $description, 'type' => $type, 'reference' => 'JV-' . Carbon::parse($date)->format('ymd')],
            array_map(fn ($l) => array_filter(['account_id' => is_int($l[0]) ? $l[0] : $this->account($l[0]), 'debit' => $l[1] > 0 ? $l[1] : null,
                'credit' => $l[1] < 0 ? -$l[1] : null, 'cost_centre_id' => $l[2] ?? null], fn ($v) => $v !== null), $lines),
            $this->treasurer,
        ));
    }

    private function monthlyCosts(int $year, float $salary, float $rent): void
    {
        for ($m = 1; $m <= 12; $m++) {
            $d = fn (int $day) => Carbon::create($year, $m, $day)->toDateString();
            $adm = $this->centre('ADM');
            $this->voucher($d(3), $this->payees['rent'], 'Office rent & utilities ' . Carbon::create($year, $m)->format('M Y'), [['5100', $rent, $adm]]);
            $this->voucher($d(8), $this->payees['internet'], 'Internet ' . Carbon::create($year, $m)->format('M Y'), [['5300', 350, $adm]]);
            $this->voucher($d(12), $this->payees['stationers'], 'Airtime & postage', [['5300', 120, $adm]], 'cash');
            $this->voucher($d(25), $this->payees['staff'], 'Salary ' . Carbon::create($year, $m)->format('M Y'), [['5000', $salary, $adm]]);
            $this->voucher($d(27), $this->payees['napsa'], 'NAPSA contributions ' . Carbon::create($year, $m)->format('M Y'), [['5010', round($salary * 0.1, 2), $adm]]);
            if ($m % 3 === 0) {
                $this->voucher($d(15), $this->payees['stationers'], 'Office supplies Q' . ($m / 3), [['5200', $year === 2025 ? 950 : 1150, $adm]]);
                $this->voucher($d(18), $this->memberPayee('Kabompo Street Bakery', '5800'), 'Board meeting refreshments Q' . ($m / 3), [['5800', 420, $adm]], 'cash');
                $this->voucher($d(20), $this->memberPayee('Mosi Print & Design', '5850'), 'Social media adverts & flyers Q' . ($m / 3), [['5850', $year === 2025 ? 600 : 800, $adm]]);
            }
        }
    }

    private function planOffice2025(): void
    {
        $this->journal('2025-01-01', 'Opening balances brought forward from the 2024 books', [['1010', 62000], ['1000', 1200], ['3100', -63200]], 'opening');
        $this->monthlyCosts(2025, 2500, 1200);
        $this->voucher('2025-03-20', $this->payees['auditor'], 'Audit fee for FY 2024', [['5700', 4500, $this->centre('ADM')]]);

        // Events and BDS before the portal handled them: summary journals from the 2025 cash books.
        $evt = $this->centre('EVT');
        $bds = $this->centre('BDS');
        foreach ([
            ['2025-03-31', 'AGM 2025 & tax clinic', 4200, 0, 5600],
            ['2025-06-30', 'Two workshops (Q2)', 6400, 0, 3900],
            ['2025-09-30', 'MSME EXPO 2025', 8600, 12000, 15800],
            ['2025-12-15', 'Year-end networking workshop', 2900, 0, 2100],
        ] as [$date, $what, $tickets, $sponsors, $costs]) {
            $this->journal($date, "2025 events summary: {$what}, ticket takings", [['1010', $tickets], ['4100', -$tickets, $evt]]);
            if ($sponsors) {
                $this->journal($date, "2025 events summary: {$what}, sponsors & exhibitors", [['1010', $sponsors], ['4110', -$sponsors, $evt]]);
            }
            $this->journal($date, "2025 events summary: {$what}, costs paid", [['5500', $costs, $evt], ['1010', -$costs]]);
        }
        $this->journal('2025-06-30', '2025 BDS summary: certificates of origin & business plans (H1)', [['1010', 3200], ['4200', -3200, $bds]]);
        $this->journal('2025-12-15', '2025 BDS summary: certificates of origin & business plans (H2)', [['1010', 4100], ['4200', -4100, $bds]]);
    }

    private function planOffice2026(): void
    {
        $this->monthlyCosts(2026, 3000, 1500);
        $adm = $this->centre('ADM');
        $adv = $this->centre('ADV');
        $this->voucher('2026-03-25', $this->payees['auditor'], 'Audit fee for FY 2025', [['5700', 5500, $adm]]);
        $this->voucher('2026-05-14', $this->payees['vp_admin'], 'Advocacy trip to Lusaka: MSME tax incentives submission', [['5400', 1400, $adv]]);
        $this->voucher('2026-09-10', $this->payees['vp_admin'], 'Advocacy trip to Lusaka: tourism levy consultation', [['5400', 1450, $adv]]);
    }

    // ── Budgets, year-end, audit, Treasurer's reports ───────────

    private function planBudgetsAndYearEnd(): void
    {
        $this->plan('2025-11-20 10:00', 'budget 2026', function () {
            $budget = app(BudgetService::class)->create(2026, 'Budget 2026', 'empty', 0, $this->treasurer);
            foreach ([
                ['4000', 'MEM', 52000, 'Subscriptions (50 members)'], ['4010', 'MEM', 1500, 'Registration fees (15 new members)'],
                ['4100', 'EVT', 36000, '7 workshops & 3 events'], ['4110', 'EVT', 40000, 'Sponsors & exhibitors'],
                ['4200', 'BDS', 15000, 'Certificates of origin, business plans, compliance'], ['4300', null, 45000, 'Donor grant (if awarded)'],
                ['4310', null, 4500, 'Grant administration fee'], ['4900', null, 600, 'Bank interest'],
                ['5000', 'ADM', 36000, 'Admin & membership officer'], ['5010', 'ADM', 3600, 'NAPSA'], ['5100', 'ADM', 18000, 'Office rent & utilities'],
                ['5200', 'ADM', 4600, 'Office supplies'], ['5300', 'ADM', 5600, 'Internet & airtime'], ['5400', 'ADV', 3000, 'Advocacy travel'],
                ['5500', 'EVT', 52000, 'Event & workshop costs'], ['5600', 'ADM', 2400, 'Bank charges'], ['5700', 'ADM', 5500, 'Audit fee'],
                ['5800', 'ADM', 9500, 'Board meetings & AGM'], ['5850', 'ADM', 4700, 'Marketing & publicity'], ['5900', 'ADM', 13000, 'Depreciation'],
                ['5950', null, 45000, 'Grant project spending'],
            ] as [$code, $centre, $amount, $description]) {
                $budget->lines()->create(['account_id' => $this->account($code), 'cost_centre_id' => $centre ? $this->centre($centre) : null, 'amount' => $amount, 'description' => $description]);
            }
            $this->at('2025-11-27 16:00');
            app(BudgetService::class)->approveByBoard($budget, '2025-11-27', 'BR/2025/11/04');
        });
        $this->plan('2026-03-28 11:30', 'AGM approves budget 2026', fn () => app(BudgetService::class)->approveByAgm(
            Budget::where('year', 2026)->where('status', Budget::BOARD_APPROVED)->firstOrFail(), '2026-03-28', 'AGM/2026/07'));

        $this->plan('2026-11-18 10:00', 'budget 2027', function () {
            $from = Budget::where('year', 2026)->whereIn('status', [Budget::BOARD_APPROVED, Budget::AGM_APPROVED])->firstOrFail();
            $budget = app(BudgetService::class)->create(2027, 'Budget 2027', "budget:{$from->id}", 8, $this->treasurer);
            $this->at('2026-12-10 16:00');
            app(BudgetService::class)->approveByBoard($budget, '2026-12-10', 'BR/2026/12/02');
        });

        $this->plan('2026-01-08 10:00', 'depreciation 2025', fn () => app(FixedAssetService::class)->run('2025-12-31', $this->treasurer));
        $this->plan('2026-02-20 15:00', 'close FY 2025', fn () => app(YearEndService::class)->close(FinancialYear::forDate('2025-06-30'), $this->treasurer));
        $this->plan('2026-03-20 11:00', 'record audit FY 2025', function () {
            $year = FinancialYear::forDate('2025-06-30');
            $path = 'finance/audit/fy2025-auditors-report.pdf';
            Storage::disk('local')->put($path, Pdf::loadHTML($this->auditReportHtml($year))->output());
            app(YearEndService::class)->markAudited($year, [
                'auditor_name' => 'Mosi & Partners Chartered Accountants', 'audit_opinion' => 'unmodified',
                'audit_signed_on' => '2026-03-18', 'audit_report_path' => $path,
            ], $this->treasurer);
        });

        $this->plan('2026-03-10 10:00', 'Treasurer report FY 2025', fn () => TreasurerReport::create([
            'financial_year_id' => FinancialYear::forDate('2025-06-30')->id, 'status' => 'draft', 'created_by' => $this->treasurer->id,
            'introduction' => 'This report presents the Chamber\'s finances for the year ended 31 December 2025, our first full year with 38 paying members.',
            'highlights' => "Membership grew to 38 businesses across all five tiers.\nThe MSME EXPO 2025 was our largest event, with ticket, exhibitor and sponsor income.\nThe year ended in a deficit, mainly staff costs and depreciation, met from reserves brought forward.",
            'challenges' => "Two first-year members did not finish paying their 2025 fees.\nNon-dues income still depends heavily on one event a year.",
            'outlook' => 'In 2026 we will hold seven workshops and three flagship events, and we have applied for donor funding for an MSME readiness programme.',
            'recommendations' => "Adopt the 2026 budget as approved by the Board.\nAppoint Mosi & Partners Chartered Accountants as auditors for FY 2026.",
        ]));
        $this->plan('2026-03-27 17:00', 'finalise Treasurer report', fn () => TreasurerReport::where('financial_year_id', FinancialYear::forDate('2025-06-30')->id)
            ->update(['status' => 'final', 'presented_on' => '2026-03-28', 'presented_by' => $this->treasurer->id]));
        $this->plan('2026-12-14 10:00', 'Treasurer report FY 2026 draft', fn () => TreasurerReport::create([
            'financial_year_id' => FinancialYear::forDate('2026-06-30')->id, 'status' => 'draft', 'created_by' => $this->treasurer->id,
            'introduction' => 'Draft: the Chamber\'s finances for the year ending 31 December 2026, to be completed after the year-end close and audit.',
        ]));
    }

    private function auditReportHtml(FinancialYear $year): string
    {
        return '<div style="font-family:serif;font-size:12px;line-height:1.5">'
            . '<h2>Independent Auditors\' Report</h2><p>To the members of the Livingstone Chamber of Commerce and Industry</p>'
            . '<h3>Opinion</h3><p>We have audited the financial statements of the Chamber for the year ended 31 December 2025, which comprise the balance sheet, '
            . 'the income and expenditure statement and the notes. In our opinion the financial statements give a true and fair view of the financial position '
            . 'of the Chamber as at 31 December 2025 and of its results for the year.</p><h3>Basis for opinion</h3>'
            . '<p>We conducted our audit in accordance with International Standards on Auditing. We are independent of the Chamber and have fulfilled our ethical responsibilities.</p>'
            . '<p style="margin-top:40px">Mosi &amp; Partners Chartered Accountants<br>Livingstone, 18 March 2026</p>'
            . '<p style="color:#888;margin-top:30px">Simulated document for test data.</p></div>';
    }

    // ── Grant ────────────────────────────────────────────────────

    private function planGrant(): void
    {
        $this->plan('2026-03-02 10:00', 'grant awarded', function () {
            $grant = Grant::create([
                'title' => 'MSME Digital & Finance Readiness Programme', 'donor' => 'Southern Province MSME Development Fund',
                'reference' => 'SPMDF/2026/014', 'status' => 'awarded', 'amount' => 60000, 'is_restricted' => true, 'admin_fee_rate' => 10,
                'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31', 'report_due_on' => '2026-10-15',
                'notes' => 'Three grant-funded workshops plus one-to-one coaching for 20 member MSMEs.',
            ]);
            $this->grantId = $grant->id;
            foreach ([['Training workshops: trainers, venues, materials', 36000], ['One-to-one business coaching', 15000], ['Digital tools & learning materials', 3000], ['Chamber administration (10%)', 6000]] as $i => [$what, $amount]) {
                $grant->budgetLines()->create(['account_id' => $this->account('5950'), 'description' => $what, 'amount' => $amount, 'sort' => $i]);
            }
        });
        $this->plan('2026-04-10 11:00', 'grant tranche 1', fn () => app(GrantService::class)->recordFunds(Grant::findOrFail($this->grantId), '2026-04-10', 30000, $this->bank, 'SPMDF-T1', $this->treasurer));
        $this->plan('2026-09-15 11:00', 'grant tranche 2', fn () => app(GrantService::class)->recordFunds(Grant::findOrFail($this->grantId), '2026-09-15', 20000, $this->bank, 'SPMDF-T2', $this->treasurer));

        foreach (['2026-06-26', '2026-07-24', '2026-08-28', '2026-09-25', '2026-10-23', '2026-11-27'] as $i => $date) {
            $this->voucherLater($date, 'coach', 'Business coaching sessions (' . ($i + 3) . ' MSMEs)', 2000, 'grant');
        }
        foreach (['2026-06-30', '2026-09-30', '2026-11-30'] as $date) {
            $this->plan(Carbon::parse($date)->setTime(17, 0), 'recognise grant income', fn () => app(GrantService::class)->recognise(Grant::findOrFail($this->grantId), $date, $this->treasurer));
        }
    }

    /** A voucher whose cost centre (grant / event) only exists once the simulation reaches it. */
    private function voucherLater(string $date, string $payeeKey, string $description, float $amount, string $centre, string $code = '5950', ?string $board = null, string $from = 'bank'): void
    {
        $this->plan(Carbon::parse($date)->setTime(8, 30), "voucher {$description}", function () use ($date, $payeeKey, $description, $amount, $centre, $code, $board, $from) {
            $centreId = match (true) {
                $centre === 'grant' => Grant::find($this->grantId)?->cost_centre_id,
                str_starts_with($centre, 'event:') => CostCentre::forEvent(ChamberEvent::findOrFail($this->events[substr($centre, 6)]))->id,
                default => $this->centre($centre),
            };
            $payee = $this->payees[$payeeKey] ?? $this->memberPayee($payeeKey, $code);
            $this->payVoucher($date, $payee, $description, [[$code, $amount, $centreId]], $from, 'eft', $board);
        });
    }

    // ── Workshops and events ─────────────────────────────────────

    private function makeEvent(string $key, array $e, array $types, int $leadDays = 35): void
    {
        $this->plan(Carbon::parse($e['event_date'])->subDays($leadDays)->setTime(9, 0), "create {$e['title']}", function () use ($key, $e, $types) {
            $event = ChamberEvent::create($e + [
                'slug' => Str::slug($e['title']) . '-' . Carbon::parse($e['event_date'])->format('Y'),
                'kind' => ChamberEvent::KIND_CHAMBER, 'audience' => ChamberEvent::AUDIENCE_PUBLIC,
                'rsvp_status' => ChamberEvent::RSVP_OPEN, 'rsvp_opens_at' => now(), 'rsvp_closes_at' => Carbon::parse($e['starts_at'])->subHours(2),
                'waitlist_enabled' => false, 'require_good_standing' => false, 'print_fee' => 5,
            ]);
            foreach ($types as $i => [$name, $price, $restricted]) {
                $event->ticketTypes()->create(['name' => $name, 'price' => $price, 'sort' => $i,
                    'audience_restriction' => $restricted ? EventTicketType::RESTRICT_MEMBERS : null]);
            }
            $this->events[$key] = $event->id;
        });
    }

    private function event(string $key): ChamberEvent
    {
        return ChamberEvent::findOrFail($this->events[$key]);
    }

    /** Members book (and later pay) for themselves and colleagues; guests book the public ticket. */
    private function bookings(string $key, Carbon $from, Carbon $to, int $memberOrders, int $guestOrders, int $maxSeats = 2): void
    {
        $span = max(1, $from->diffInDays($to));
        for ($i = 0; $i < $memberOrders + $guestOrders; $i++) {
            $member = $i < $memberOrders;
            $when = $from->copy()->addDays((int) round($span * $i / ($memberOrders + $guestOrders)))->setTime(8 + $i % 10, ($i * 13) % 60);
            $seats = $this->r(1, $maxSeats);
            $pay = $this->r(0, 9) < 5 ? 'bank_deposit' : 'office';
            $unpaid = $this->r(0, 11) === 0;
            $this->plan($when, "booking {$key}", function () use ($key, $member, $seats, $pay, $unpaid) {
                $event = $this->event($key);
                $type = $event->ticketTypes()->where('audience_restriction', $member ? EventTicketType::RESTRICT_MEMBERS : null)->orderBy('sort')->first()
                    ?? $event->ticketTypes()->orderBy('sort')->first();
                $business = null;
                $user = null;
                if ($member) {
                    $taken = EventOrder::where('chamber_event_id', $event->id)->whereNotNull('business_profile_id')->pluck('business_profile_id');
                    $business = BusinessProfile::where('is_active', true)->whereNotIn('id', $taken)->inRandomOrder()->first();
                    if (! $business) {
                        return;
                    }
                    $user = $business->user;
                    $seats = min($seats, max(1, (int) ($business->eventDelegateLimit($event) ?? 2)));
                }
                $buyerName = $user?->name ?? $this->person();
                $buyer = ['name' => $buyerName, 'email' => $user?->email ?? 'guest' . (++$this->guestNo) . '@example.com', 'phone' => '+26097' . $this->r(1000000, 9999999)];
                $attendees = [['name' => $buyerName, 'email' => $buyer['email']]];
                for ($s = 1; $s < $seats; $s++) {
                    $attendees[] = ['name' => $this->person()];
                }
                $order = app(EventCheckoutService::class)->start($event, $buyer, [['ticket_type_id' => $type->id, 'attendees' => $attendees]], $user, $business, (float) $type->price > 0 ? $pay : null);
                if ($order->status !== EventOrder::STATUS_PENDING || $unpaid) {
                    return;
                }
                $this->at(now()->addDays($this->r(0, 3))->setTime(11, 0)->min(Carbon::parse($event->starts_at)->subHours(3)));
                app(EventPaymentService::class)->recordOfficePayment($order->fresh(), $pay === 'office' ? EventOrder::METHOD_CASH : EventOrder::METHOD_BANK,
                    $this->secretariat, $pay === 'office' ? null : 'DEP' . $this->r(10000, 99999));
            });
        }
    }

    /** On the day: walk-ins pay cash at the desk, unpaid bookings lapse, and most ticket holders are scanned in. */
    private function eventDay(string $key, Carbon $start, int $walkIns, int $maxSeats = 1, int $showRate = 88): void
    {
        for ($i = 0; $i < $walkIns; $i++) {
            $seats = $this->r(1, $maxSeats);
            $this->plan($start->copy()->subMinutes(40 - $i % 35), "walk-in {$key}", function () use ($key, $seats) {
                $event = $this->event($key);
                $type = $event->ticketTypes()->whereNull('audience_restriction')->orderBy('sort')->firstOrFail();
                $name = $this->person();
                $attendees = array_map(fn ($n) => ['name' => $n], array_merge([$name], array_map(fn () => $this->person(), range(1, $seats))));
                $attendees = array_slice($attendees, 0, $seats);
                $order = app(EventCheckoutService::class)->start($event, ['name' => $name, 'email' => 'guest' . (++$this->guestNo) . '@example.com'],
                    [['ticket_type_id' => $type->id, 'attendees' => $attendees]], null, null, EventOrder::METHOD_CASH, true);
                if ($order->status === EventOrder::STATUS_PENDING) {
                    app(EventPaymentService::class)->recordOfficePayment($order, EventOrder::METHOD_CASH, $this->secretariat);
                }
            });
        }
        $this->plan($start->copy()->subMinutes(45), "expire unpaid {$key}", fn () => app(EventPaymentService::class)->expireStale());
        $this->plan($start->copy()->addHours(5), "cancel unpaid {$key}", function () use ($key) {
            foreach (EventOrder::where('chamber_event_id', $this->events[$key])->where('status', EventOrder::STATUS_PENDING)->get() as $order) {
                app(EventPaymentService::class)->cancelOrder($order, $this->secretariat, 'Not paid by the day of the event', false);
            }
        });
        $this->plan($start->copy()->addMinutes(50), "check-in {$key}", function () use ($key, $showRate) {
            $event = $this->event($key);
            foreach (EventTicket::where('chamber_event_id', $event->id)->where('status', EventTicket::STATUS_VALID)->whereNull('checked_in_at')->get() as $ticket) {
                if ($this->r(1, 100) <= $showRate) {
                    app(EventPaymentService::class)->checkIn($ticket->code, $event, $this->secretariat);
                }
            }
        });
    }

    private function planWorkshops(): void
    {
        $workshops = [
            ['w1', '2026-02-18', 'ZRA Tax Compliance & Smart Invoice Clinic', 'Falls Lodge & Conference Centre', 150, 250, 'Kasonde Accounting & Tax Services', 1500, false],
            ['w2', '2026-03-25', 'Digital Marketing for Tourism SMEs', 'Zambezi Riverside Hotel & Spa', 150, 300, 'digital', 2000, false],
            ['w3', '2026-05-20', 'Bankable Business Plans & Access to Finance', 'Falls Lodge & Conference Centre', 100, 250, 'coach', 3000, true],
            ['w4', '2026-06-24', 'Workplace Safety & WCFCB Compliance', 'Falls Lodge & Conference Centre', 150, 250, 'safework', 1800, false],
            ['w5', '2026-08-19', 'Customer Service Excellence in Hospitality', 'Zambezi Riverside Hotel & Spa', 150, 300, 'hospitality', 2000, false],
            ['w6', '2026-09-23', 'Export Readiness & Cross-border Trade (COMESA & SADC)', 'Falls Lodge & Conference Centre', 100, 250, 'coach', 3000, true],
            ['w7', '2026-11-11', 'Year-end Bookkeeping & Financial Statements for SMEs', 'Falls Lodge & Conference Centre', 100, 250, 'Kasonde Accounting & Tax Services', 2500, true],
        ];
        foreach ($workshops as [$key, $date, $title, $venue, $memberPrice, $guestPrice, $trainer, $fee, $grantFunded]) {
            $start = Carbon::parse("{$date} 09:00");
            $this->makeEvent($key, [
                'title' => $title, 'type' => 'Workshop', 'event_date' => $date, 'starts_at' => $start, 'ends_at' => Carbon::parse("{$date} 13:00"),
                'venue' => "{$venue}, Livingstone", 'capacity' => 40,
                'description' => "A half-day practical workshop for Livingstone businesses: {$title}." . ($grantFunded ? ' Part of the MSME Digital & Finance Readiness Programme.' : ''),
            ], [['Member', $memberPrice, true], ['Non-member', $guestPrice, false]]);
            $this->bookings($key, $start->copy()->subDays(30), $start->copy()->subDays(1), $this->r(10, 14), $this->r(5, 8));
            $this->eventDay($key, $start, $this->r(1, 3));

            $centre = $grantFunded ? 'grant' : "event:{$key}";
            $code = $grantFunded ? '5950' : '5500';
            $this->voucherLater($start->copy()->addDays(2)->toDateString(), $trainer, "Trainer fee: {$title}", $fee, $centre, $code);
            $this->voucherLater($start->copy()->addDays(2)->toDateString(), $venue, "Venue & refreshments: {$title}", $this->r(9, 13) * 100, $centre, $code);
            $this->voucherLater($start->copy()->subDays(3)->toDateString(), 'stationers', "Workshop materials: {$title}", 350, $centre, $code, null, 'cash');
        }
    }

    private function planEvents(): void
    {
        // Annual General Meeting & business breakfast.
        $agm = Carbon::parse('2026-03-28 08:30');
        $this->makeEvent('agm', [
            'title' => 'Annual General Meeting 2026 & Business Breakfast', 'type' => 'Conference', 'event_date' => '2026-03-28',
            'starts_at' => $agm, 'ends_at' => Carbon::parse('2026-03-28 13:00'), 'venue' => 'Falls Lodge & Conference Centre, Livingstone', 'capacity' => 120,
            'description' => 'The Chamber\'s AGM: annual report, audited FY 2025 accounts, Treasurer\'s report, the 2026 budget and conferment of honorary membership, followed by a business breakfast.',
        ], [['Member delegate', 0, true], ['Guest', 200, false]]);
        $this->bookings('agm', $agm->copy()->subDays(30), $agm->copy()->subDays(1), 30, 8, 2);
        $this->eventDay('agm', $agm, 2, 1, 92);
        $this->sponsor('agm', '2026-03-02', 'Southern Grain Millers Ltd', 'AGM breakfast sponsor', 3000, 20);
        $this->voucherLater('2026-03-30', 'Falls Lodge & Conference Centre', 'AGM venue hire', 2500, 'event:agm', '5800');
        $this->voucherLater('2026-03-30', 'Mosi Catering Services', 'AGM business breakfast catering', 4800, 'event:agm', '5800');
        $this->voucherLater('2026-03-24', 'Mosi Print & Design', 'Printing of annual report & audited accounts', 650, 'event:agm', '5800');

        // MSME EXPO (three days, showgrounds).
        $expo = Carbon::parse('2026-07-23 09:00');
        $this->makeEvent('expo', [
            'title' => 'Livingstone MSME EXPO 2026', 'type' => 'Expo', 'event_date' => '2026-07-23', 'event_end_date' => '2026-07-25',
            'starts_at' => $expo, 'ends_at' => Carbon::parse('2026-07-25 17:00'), 'venue' => 'Livingstone Showgrounds', 'capacity' => 2000,
            'description' => 'Three days of exhibitors, buyers and business clinics for Southern Province MSMEs.',
        ], [['Day visitor', 50, false], ['3-day pass', 100, false]], 75);
        $this->bookings('expo', $expo->copy()->subDays(25), $expo->copy()->subDays(1), 0, 30, 4);
        foreach ([0, 1, 2] as $day) {
            $this->eventDay('expo', $expo->copy()->addDays($day), 28, 5, 95);
        }
        $this->sponsor('expo', '2026-06-08', 'Victoria Falls Microfinance Ltd', 'EXPO Gold sponsor', 15000, 30);
        $this->sponsor('expo', '2026-06-08', 'Southern Insurance Brokers', 'EXPO Silver sponsor', 7500, 45);
        $this->plan('2026-06-15 10:00', 'EXPO member booths', function () {
            $members = BusinessProfile::where('is_active', true)->where('standing', BusinessProfile::STANDING_GOOD)->inRandomOrder()->limit(14)->get();
            foreach ($members as $i => $p) {
                $this->issueAndReceive(Customer::forProfile($p), 'expo', 'Exhibition booth (3 days), member rate', 750, $i === 13 ? null : $this->r(3, 30), 'event_sponsorship');
            }
            foreach (['Chiyota Lodge', 'Nakatindi Farmers Cooperative', 'Sesheke Honey Producers', 'Kafue Solar Solutions', 'Choma Leather Works', 'Zimba Fresh Juices'] as $name) {
                $this->issueAndReceive(Customer::firstOrCreate(['name' => $name], ['is_active' => true]), 'expo', 'Exhibition booth (3 days)', 1200, $this->r(3, 25), 'event_sponsorship');
            }
        });
        $this->voucherLater('2026-07-20', 'events_hire', 'EXPO tents, stage & PA hire', 14500, 'event:expo', '5500', 'BR/2026/06/03');
        $this->voucherLater('2026-07-15', 'showgrounds', 'EXPO showgrounds hire', 6000, 'event:expo');
        $this->voucherLater('2026-07-27', 'security', 'EXPO security (3 days)', 1800, 'event:expo');
        $this->voucherLater('2026-07-06', 'Mosi Print & Design', 'EXPO banners, flyers & programmes', 3200, 'event:expo', '5850');
        $this->voucherLater('2026-07-08', 'radio', 'EXPO radio adverts', 1500, 'event:expo', '5850');

        // Business cruise & networking evening.
        $cruise = Carbon::parse('2026-10-30 17:00');
        $this->makeEvent('cruise', [
            'title' => 'Zambezi Business Cruise & Networking Evening', 'type' => 'Networking', 'event_date' => '2026-10-30',
            'starts_at' => $cruise, 'ends_at' => Carbon::parse('2026-10-30 20:30'), 'venue' => 'Zambezi River (boarding at the Zambezi Sunset Cruises jetty)', 'capacity' => 80,
            'description' => 'A sunset cruise for members and partners: networking, dinner and live music on the Zambezi.',
        ], [['Member', 450, true], ['Non-member', 600, false]]);
        $this->bookings('cruise', $cruise->copy()->subDays(30), $cruise->copy()->subDays(2), 24, 9, 3);
        $this->eventDay('cruise', $cruise, 0, 1, 96);
        $this->sponsor('cruise', '2026-10-01', 'Zambezi Riverside Hotel & Spa', 'Cruise evening sponsor', 5000, 14);
        $this->voucherLater('2026-10-26', 'Zambezi Sunset Cruises', 'Boat charter & dinner for the business cruise', 18000, 'event:cruise', '5500', 'BR/2026/09/02');
        $this->voucherLater('2026-11-02', 'Mukuni Arts Cooperative', 'Live band for the business cruise', 2500, 'event:cruise');
        $this->voucherLater('2026-11-02', 'Lungu Photography Studio', 'Event photography: business cruise', 1200, 'event:cruise');
    }

    private function sponsor(string $key, string $date, string $company, string $what, float $amount, ?int $payDays): void
    {
        $this->plan(Carbon::parse($date)->setTime(10, 0), "sponsor {$company}", fn () => $this->issueAndReceive(Customer::forProfile($this->profile($company)), $key, $what, $amount, $payDays, 'event_sponsorship'));
    }

    /** Issue a sales invoice now and receive it after $payDays (null = still owed). */
    private function issueAndReceive(Customer $customer, ?string $eventKey, string $description, ?float $price, ?int $payDays, ?string $accountKey = null, ?Service $service = null, float $qty = 1, ?float $partFirst = null): void
    {
        $sales = app(SalesInvoiceService::class);
        $line = $service ? ['service_id' => $service->id, 'quantity' => $qty] : ['description' => $description, 'quantity' => $qty, 'unit_price' => $price, 'account_id' => Account::system($accountKey)->id];
        $invoice = $sales->issue($sales->saveDraft(['customer_id' => $customer->id, 'issue_date' => now(), 'chamber_event_id' => $eventKey ? $this->events[$eventKey] : null], [$line], null, $this->treasurer), $this->treasurer);
        if ($payDays === null) {
            return;
        }
        $method = ['bank_transfer', 'bank_transfer', 'mobile_money', 'cash', 'bank_transfer'][$invoice->id % 5];
        $parts = $partFirst ? [$partFirst, null] : [null];
        foreach ($parts as $n => $part) {
            $on = now()->copy()->addDays($payDays * ($n + 1))->setTime(11, 0);
            $this->agenda[] = [$on, $this->seq++, "receipt {$invoice->number}", function () use ($invoice, $method, $part, $on) {
                $invoice = $invoice->fresh();
                app(SalesInvoiceService::class)->receive($invoice, [
                    'amount' => $part ?? $invoice->balance(), 'received_on' => $on->toDateString(), 'method' => $method,
                    'bank_account_id' => $method === 'cash' ? $this->cash->id : $this->bank->id, 'reference' => strtoupper($method[0]) . $this->r(10000, 99999),
                ], $this->treasurer);
            }];
        }
    }

    // ── Business development services ────────────────────────────

    private function planBds(): void
    {
        $this->plan('2026-01-05 09:00', 'BDS catalogue', function () {
            $bds = $this->centre('BDS');
            $acct = Account::system('bds_income')->id;
            foreach ([
                ['Certificate of origin (COMESA/SADC)', 'certificate', 350, 250],
                ['Business plan & bankable proposal writing', 'plan', 2500, 1800],
                ['Company registration assistance (PACRA)', 'application', 600, 450],
                ['Tax return preparation support', 'return', 1200, 900],
            ] as [$name, $unit, $price, $member]) {
                Service::create(['name' => $name, 'category' => 'bds', 'unit' => $unit, 'price' => $price, 'member_price' => $member, 'account_id' => $acct, 'cost_centre_id' => $bds, 'is_active' => true]);
            }
        });

        $jobs = [
            // date, customer (member company or other name), service no., qty, days to pay (null = owed), part payment first
            ['2026-01-20', 'Mukuni Wholesale & Distribution', 0, 4, 9], ['2026-02-04', '*Chiyota Lodge', 1, 1, 21],
            ['2026-02-23', 'Kazungula Cross-Border Traders', 0, 2, 35], ['2026-03-03', '*Simonga Fish Traders', 2, 1, 2],
            ['2026-03-10', 'Livingstone Cross-border Freight', 0, 6, 12], ['2026-04-15', 'Mukuni Wholesale & Distribution', 0, 3, 8],
            ['2026-05-12', 'Southern Grain Millers Ltd', 0, 3, 14], ['2026-06-02', 'Livingstone Cross-border Freight', 0, 5, 10],
            ['2026-06-05', 'Kalomo Road Pharmacy', 3, 1, 20], ['2026-06-08', 'Sinde Guest House', 3, 1, 30],
            ['2026-06-10', 'Maramba Poultry Farm', 1, 1, 25], ['2026-06-20', 'Zambezi Sunset Cruises', 3, 1, 15],
            ['2026-07-08', 'Mukuni Wholesale & Distribution', 0, 5, 7], ['2026-07-21', '*Hope Tailoring Collective', 2, 1, 5],
            ['2026-08-18', 'Southern Grain Millers Ltd', 0, 4, 16], ['2026-08-25', '*Nakatindi Farmers Cooperative', 1, 1, 40],
            ['2026-09-01', 'Livingstone Cross-border Freight', 0, 6, 11], ['2026-10-05', 'Linda Farm Fresh Eggs', 1, 1, 20, 900],
            ['2026-10-14', 'Mukuni Wholesale & Distribution', 0, 4, 9], ['2026-11-24', 'Livingstone Cross-border Freight', 0, 5, null],
            ['2026-11-30', '*Kabuyu Honey Producers', 2, 1, null], ['2026-12-03', 'Southern Grain Millers Ltd', 0, 3, null],
        ];
        foreach ($jobs as $job) {
            [$date, $who, $serviceNo, $qty, $days] = $job;
            $part = $job[5] ?? null;
            $this->plan(Carbon::parse($date)->setTime(10, 30), "BDS {$who}", function () use ($who, $serviceNo, $qty, $days, $part) {
                $customer = str_starts_with($who, '*')
                    ? Customer::firstOrCreate(['name' => substr($who, 1)], ['is_active' => true])
                    : Customer::forProfile($this->profile($who));
                $service = Service::orderBy('id')->skip($serviceNo)->firstOrFail();
                $this->issueAndReceive($customer, null, $service->name, null, $days, null, $service, $qty, $part);
            });
        }
    }

    // ── Fixed assets ─────────────────────────────────────────────

    private function planAssets(): void
    {
        $this->plan('2025-01-01 08:00', 'opening assets', function () {
            $fa = app(FixedAssetService::class);
            foreach ([
                ['Dell laptops (2)', 'computers', '2023-06-15', 14000, 'Secretariat office'],
                ['Office furniture: desks, chairs, filing cabinets', 'furniture', '2022-03-01', 18000, 'Secretariat office'],
                ['Projector & portable PA system', 'event_equipment', '2024-02-10', 12500, 'Store room'],
                ['Branded gazebo tents (4)', 'event_equipment', '2024-07-01', 9000, 'Store room'],
            ] as [$name, $category, $bought, $cost, $where]) {
                $fa->register([
                    'name' => $name, 'category' => $category, 'acquired_on' => $bought, 'cost' => $cost, 'location' => $where, 'custodian' => 'Precious Mwanza',
                    'acquisition_source' => 'opening', 'opening_date' => '2025-01-01', 'insurer' => 'Zambezi General Insurance',
                    'policy_number' => 'ZGI-OFF-2291', 'insured_value' => $cost, 'insurance_expires_on' => '2027-01-15',
                ], $this->treasurer);
            }
        });
        $this->plan('2026-04-14 10:00', 'buy laptop', fn () => app(FixedAssetService::class)->register([
            'name' => 'HP laptop for the admin officer', 'category' => 'computers', 'acquired_on' => '2026-04-14', 'cost' => 9800, 'supplier' => 'Zambezi IT Solutions',
            'location' => 'Secretariat office', 'custodian' => 'Precious Mwanza', 'acquisition_source' => 'payables',
            'insurer' => 'Zambezi General Insurance', 'policy_number' => 'ZGI-OFF-2291', 'insured_value' => 9800, 'insurance_expires_on' => '2027-01-15',
        ], $this->treasurer));
        $this->voucher('2026-04-30', $this->memberPayee('Zambezi IT Solutions', '2000'), 'HP laptop (invoice ZIT-0412)', [['2000', 9800]]);
        $this->plan('2026-07-06 10:00', 'buy EXPO backdrop', fn () => app(FixedAssetService::class)->register([
            'name' => 'EXPO stage backdrop & roll-up banners', 'category' => 'event_equipment', 'acquired_on' => '2026-07-06', 'cost' => 4600,
            'supplier' => 'Mosi Print & Design', 'location' => 'Store room', 'acquisition_source' => 'bank', 'bank_account_id' => $this->bank->id,
        ], $this->treasurer));
        foreach (['2026-03-31', '2026-06-30', '2026-09-30', '2026-11-30'] as $end) {
            $this->plan(Carbon::parse($end)->addDays(5)->setTime(9, 0), "depreciation {$end}", fn () => app(FixedAssetService::class)->run($end, $this->treasurer));
        }
    }

    // ── Month ends: banking cash, sweeping Lenco, reconciling ───

    private function planMonthEnds(): void
    {
        for ($m = Carbon::create(2025, 1, 31); $m->lte(Carbon::parse('2026-11-30')); $m = $m->copy()->addDay()->endOfMonth()->startOfDay()) {
            $end = $m->copy();
            $this->plan($end->copy()->setTime(16, 30), 'bank the cash', function () use ($end) {
                $cash = app(LedgerService::class)->balance($this->cash->account, $end->copy()->endOfDay());
                if ($cash > 1500) {
                    $amount = round($cash - 1500, 2);
                    app(LedgerService::class)->post(['entry_date' => $end, 'description' => 'Cash banked (float of ZMW 1,500 kept)', 'type' => 'manual', 'reference' => 'DEP-' . $end->format('ym')], [
                        ['account_id' => $this->bank->account_id, 'debit' => $amount], ['account_id' => $this->cash->account_id, 'credit' => $amount],
                    ], $this->treasurer);
                }
            });
            $this->plan($end->copy()->setTime(16, 45), 'Lenco settlement', function () use ($end) {
                $held = app(LedgerService::class)->balance($this->lenco->account, $end->copy()->endOfDay());
                if ($held > 0) {
                    $fee = round($held * 0.025, 2);
                    app(LedgerService::class)->post(['entry_date' => $end, 'description' => 'Lenco settlement to bank, less 2.5% collection fee', 'type' => 'manual', 'reference' => 'LEN-' . $end->format('ym')], [
                        ['account_id' => $this->bank->account_id, 'debit' => round($held - $fee, 2)],
                        ['account_id' => Account::system('bank_charges')->id, 'cost_centre_id' => $this->centre('ADM'), 'debit' => $fee],
                        ['account_id' => $this->lenco->account_id, 'credit' => $held],
                    ], $this->treasurer);
                }
            });
            $done = $end->copy()->addDays(5)->setTime(10, 0);
            foreach ([$this->bank, $this->cash, $this->lenco] as $bank) {
                $this->plan($done, "reconcile {$bank->name} {$end->format('M Y')}", fn () => $this->reconcile($bank, $end));
            }
        }
    }

    /** Make the month's statement from what cleared, import it, match it, book the charges, sign off. */
    private function reconcile(BankAccount $bank, Carbon $monthEnd): void
    {
        $svc = app(BankReconciliationService::class);
        $isBank = $bank->id === $this->bank->id;
        $rows = [];
        $outgoing = 0;
        foreach ($svc->unmatchedLedgerLines($bank, $monthEnd) as $line) {
            $amount = BankReconciliationService::signed($line);
            $lag = $isBank ? ($amount < 0 ? $line->id % 5 : $line->id % 2) : 0;
            $clear = $line->entry->entry_date->copy()->addDays($lag);
            if ($clear->gt($monthEnd)) {
                continue; // still in the bank's clearing next month
            }
            $clear = $clear->max($monthEnd->copy()->startOfMonth());
            $rows[] = [$clear, $line, $amount];
            $outgoing += $amount < 0 ? 1 : 0;
        }
        usort($rows, fn ($a, $b) => [$a[0]->toDateString(), $a[1]->id] <=> [$b[0]->toDateString(), $b[1]->id]);

        $balance = (float) ($bank->reconciliations()->orderByDesc('statement_date')->value('statement_balance') ?? 0);
        $file = tempnam(sys_get_temp_dir(), 'stmt');
        $fh = fopen($file, 'w');
        fputcsv($fh, ['Date', 'Description', 'Reference', 'Amount', 'Balance'], ',', '"', '\\');
        foreach ($rows as [$date, $line, $amount]) {
            $balance = round($balance + $amount, 2);
            fputcsv($fh, [$date->toDateString(), Str::limit($line->entry->description, 80, ''), $line->entry->reference, number_format($amount, 2, '.', ''), number_format($balance, 2, '.', '')], ',', '"', '\\');
        }
        $fee = $isBank ? 85 + 12 * $outgoing : 0;
        if ($fee) {
            $balance = round($balance - $fee, 2);
            fputcsv($fh, [$monthEnd->toDateString(), 'Monthly service fee & transaction charges', 'CHG' . $monthEnd->format('ym'), number_format(-$fee, 2, '.', ''), number_format($balance, 2, '.', '')], ',', '"', '\\');
        }
        fclose($fh);

        if ($rows || $fee) {
            $batch = $svc->importCsv($bank, $file)['batch'];
            $svc->autoMatch($bank, $this->treasurer);
            $statement = $bank->statementLines()->where('import_batch', $batch)->orderBy('id')->get();
            foreach ($statement as $i => $st) {
                if ($st->status !== \App\Models\BankStatementLine::UNMATCHED) {
                    continue;
                }
                if (! isset($rows[$i])) {
                    $svc->book($st, Account::system('bank_charges')->id, $this->centre('ADM'), 'Bank charges ' . $monthEnd->format('M Y'), $this->treasurer);
                    continue;
                }
                $open = $svc->unmatchedLedgerLines($bank, $monthEnd);
                $partner = $open->firstWhere('id', $rows[$i][1]->id)
                    ?? $open->first(fn ($l) => abs(BankReconciliationService::signed($l) - (float) $st->amount) < 0.005);
                $svc->match($st, $partner, $this->treasurer);
            }
        }
        @unlink($file);
        $svc->signOff($bank, $monthEnd, $balance, 'Statement for ' . $monthEnd->format('F Y'), $this->treasurer);
    }
}
