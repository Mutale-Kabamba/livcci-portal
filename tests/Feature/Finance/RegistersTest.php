<?php

namespace Tests\Feature\Finance;

use App\Filament\Pages\ArrearsRegister;
use App\Filament\Resources\FixedAssets\Pages\CreateFixedAsset;
use App\Filament\Resources\FixedAssets\Pages\ListFixedAssets;
use App\Filament\Resources\FixedAssets\Pages\ViewFixedAsset;
use App\Mail\AssetInsuranceAlertMail;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BusinessProfile;
use App\Models\FinancialYear;
use App\Models\FixedAsset;
use App\Models\MembershipSubscription;
use App\Models\User;
use App\Services\Finance\ArrearsService;
use App\Services\Finance\FixedAssetService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\TrialBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class RegistersTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow('2027-08-05 10:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
        $this->bank = BankAccount::whereHas('account', fn ($q) => $q->where('system_key', 'bank'))->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function balance(string $key, ?int $profile = null): float
    {
        return app(LedgerService::class)->balance(Account::system($key), null, null, $profile);
    }

    private function assets(): FixedAssetService
    {
        return app(FixedAssetService::class);
    }

    public function test_straight_line_purchase_and_catch_up_depreciation(): void
    {
        $laptop = $this->assets()->register(['name' => 'Office laptops (4)', 'category' => 'office_equipment', 'acquired_on' => '2027-01-15',
            'cost' => 12000, 'useful_life_years' => 5, 'acquisition_source' => 'bank', 'bank_account_id' => $this->bank->id]);
        $this->assertSame('FA-0001', $laptop->tag);
        $this->assertNotNull($laptop->acquisition_journal_entry_id);
        $this->assertEquals(12000, $this->balance('fixed_assets'));

        $run = $this->assets()->run('2027-06-15');
        $this->assertSame('2027-06-30', $run->period_end->toDateString(), 'runs go to the month end');
        $this->assertEquals(1200, (float) $run->total, 'six months of 200');
        $this->assertEquals(-1200, $this->balance('accumulated_depreciation'));
        $this->assertEquals(1200, $this->balance('depreciation'));

        try {
            $this->assets()->run('2027-05-31');
            $this->fail('A second run for an earlier period was accepted.');
        } catch (ValidationException) {
        }

        $this->assets()->run('2027-07-31');
        $this->assertEquals(1400, $laptop->fresh()->accumulatedDepreciation());
        $this->assertEquals(10600, $laptop->fresh()->bookValue());

        $r = $this->assets()->reconcile();
        $this->assertEquals(0, $r['cost_difference']);
        $this->assertEquals(0, $r['depreciation_difference']);

        $this->expectException(RuntimeException::class);
        $laptop->fresh()->update(['cost' => 15000]);
    }

    public function test_opening_balance_asset_and_reducing_balance_vehicle(): void
    {
        $building = $this->assets()->register(['name' => 'Office fit-out', 'category' => 'furniture', 'acquired_on' => '2020-01-01',
            'cost' => 10000, 'useful_life_years' => 10, 'acquisition_source' => 'opening', 'opening_date' => '2026-12-31']);
        $this->assertEquals(7000, (float) $building->opening_accumulated_depreciation, '84 of 120 months worked out when left blank');
        $this->assertEquals(10000, $this->balance('fixed_assets'));
        $this->assertEquals(3000, $this->balance('opening_balance'));

        $vehicle = $this->assets()->register(['name' => 'Toyota Hilux', 'category' => 'vehicles', 'acquired_on' => '2027-01-01',
            'cost' => 100000, 'acquisition_source' => 'payables', 'supplier' => 'Toyota Zambia']);
        $this->assertSame('reducing_balance', $vehicle->method);
        $this->assertEquals(25, (float) $vehicle->rate);
        $this->assertEquals(100000, $this->balance('payables'));

        $land = $this->assets()->register(['name' => 'Plot 12, Mosi-oa-Tunya Rd', 'category' => 'land', 'acquired_on' => '2027-02-01', 'cost' => 50000]);

        $run = $this->assets()->run('2027-12-31');
        $charges = $run->charges->pluck('amount', 'fixed_asset_id');
        $this->assertEquals(1000, (float) $charges[$building->id], 'twelve months of 83.33 after the opening date');
        $this->assertEquals(25000, (float) $charges[$vehicle->id]);
        $this->assertArrayNotHasKey($land->id, $charges->all(), 'land is not depreciated');

        $tb = app(TrialBalanceService::class)->build(FinancialYear::forDate(now()));
        $this->assertTrue($tb['balanced']);
    }

    public function test_sale_brings_depreciation_up_to_date_and_posts_the_loss(): void
    {
        $pc = $this->assets()->register(['name' => 'Desktop PC', 'category' => 'computers', 'acquired_on' => '2027-01-01',
            'cost' => 3600, 'acquisition_source' => 'bank', 'bank_account_id' => $this->bank->id]);

        $pc = $this->assets()->dispose($pc, '2027-06-15', 2000, $this->bank, 'Sold to staff member');
        $this->assertSame(FixedAsset::DISPOSED, $pc->status);
        $this->assertEquals(600, $pc->accumulatedDepreciation(), 'six months at 100 charged before the sale');
        $this->assertEquals(0, $this->balance('fixed_assets'));
        $this->assertEquals(0, $this->balance('accumulated_depreciation'));
        $this->assertEquals(-1000, $this->balance('disposal_gain'), 'book value 3000 sold for 2000');
        $this->assertSame([], $this->assets()->preview(Carbon::parse('2027-12-31')));

        $tracker = app(\App\Services\Finance\RevenueReportService::class)->nonDuesTracker(2027, 2027)[2027];
        $this->assertEquals(0, $tracker['income'], 'disposals are not revenue');

        $this->expectException(ValidationException::class);
        $this->assets()->dispose($pc, '2027-07-01');
    }

    public function test_insurance_alerts_go_to_the_treasurer(): void
    {
        $this->assets()->register(['name' => 'Projector', 'category' => 'office_equipment', 'acquired_on' => '2027-01-01', 'cost' => 8000,
            'insurer' => 'ZSIC', 'policy_number' => 'P-1', 'insurance_expires_on' => '2027-08-20']);
        $this->assets()->register(['name' => 'Generator', 'category' => 'office_equipment', 'acquired_on' => '2027-01-01', 'cost' => 9000,
            'insurer' => 'ZSIC', 'insurance_expires_on' => '2028-03-01']);

        $this->assertSame(1, FixedAsset::insuranceDue()->count());
        $this->artisan('finance:asset-alerts')->assertSuccessful();
        Mail::assertSent(AssetInsuranceAlertMail::class, fn ($m) => $m->hasTo($this->treasurer->email) && $m->assets->count() === 1);
    }

    private function member(string $standing, array $owed, array $extra = []): BusinessProfile
    {
        $profile = BusinessProfile::factory()->create();
        $profile->forceFill(['standing' => $standing] + $extra)->saveQuietly();
        MembershipSubscription::where('business_profile_id', $profile->id)->delete();
        foreach ($owed as $year => [$due, $paid]) {
            MembershipSubscription::create(['business_profile_id' => $profile->id, 'year' => $year, 'due_date' => "{$year}-01-01",
                'amount_due' => $due, 'amount_paid' => $paid, 'paid_in_full_at' => $paid >= $due ? now() : null]);
        }

        return $profile;
    }

    public function test_arrears_register_ages_debts_and_follows_the_constitution(): void
    {
        $voteless = $this->member(BusinessProfile::STANDING_VOTING_SUSPENDED, [2026 => [1800, 1800], 2027 => [1800, 800]]);
        $suspended = $this->member(BusinessProfile::STANDING_SUSPENDED, [2026 => [1800, 0], 2027 => [1800, 0]], ['default_notice_at' => '2027-07-20']);
        $removed = $this->member(BusinessProfile::STANDING_TERMINATED, [2025 => [1500, 0], 2026 => [1800, 0], 2027 => [1800, 0]],
            ['terminated_at' => '2027-04-01', 'reinstatement_deadline' => '2027-06-30']);
        $applicant = $this->member(BusinessProfile::STANDING_PENDING, [2027 => [1800, 0]]);
        $this->member(BusinessProfile::STANDING_GOOD, [2027 => [1800, 1800]]);

        $service = app(ArrearsService::class);
        $rows = $service->rows();
        $this->assertSame([$removed->id, $suspended->id, $voteless->id], array_map(fn ($r) => $r['profile']->id, $rows), 'largest debts first; applicants excluded');
        $this->assertEquals([2025 => 1500, 2026 => 1800, 2027 => 1800], $rows[0]['years']);
        $this->assertEquals(['current' => 1800, 'one_year' => 1800, 'older' => 1500], $rows[0]['buckets']);
        $this->assertTrue($rows[2]['vote_lapsed']);
        $this->assertTrue($rows[0]['can_write_off']);
        $this->assertFalse($rows[1]['can_write_off']);

        $summary = $service->summary($rows);
        $this->assertSame(3, $summary['members']);
        $this->assertEquals(9700, $summary['total']);
        $this->assertSame([2025, 2026, 2027], $service->years($rows));
        $this->assertCount(4, $service->rows(['include_applicants' => true]));
        $this->assertCount(1, $service->rows(['standing' => BusinessProfile::STANDING_SUSPENDED]));

        // The removed member's invoices are in the books.
        app(LedgerService::class)->post(['entry_date' => '2027-01-01', 'description' => 'Invoices'], [
            ['account_id' => Account::system('member_receivables')->id, 'business_profile_id' => $removed->id, 'debit' => 5100],
            ['account_id' => Account::system('subscription_income')->id, 'credit' => 5100],
        ]);

        try {
            $service->writeOff($suspended, 'BR-2027-14');
            $this->fail('A member still able to be reinstated was written off.');
        } catch (ValidationException) {
        }

        $this->assertEquals(5100, $service->writeOff($removed, 'BR-2027-14'));
        $this->assertEquals(0, $this->balance('member_receivables', $removed->id));
        $this->assertEquals(5100, $this->balance('bad_debts'));
        $this->assertSame(BusinessProfile::STANDING_TERMINATED, $removed->fresh()->standing);
        $this->assertCount(2, $service->rows());
    }

    public function test_register_screens(): void
    {
        $this->actingAs($this->treasurer);
        $removed = $this->member(BusinessProfile::STANDING_TERMINATED, [2026 => [1800, 0]], ['terminated_at' => '2027-04-01', 'reinstatement_deadline' => '2027-06-30']);

        Livewire::test(CreateFixedAsset::class)
            ->fillForm(['name' => 'Boardroom table', 'category' => 'furniture', 'acquired_on' => '2027-03-10', 'cost' => 6000,
                'method' => 'straight_line', 'useful_life_years' => 10, 'acquisition_source' => 'bank', 'bank_account_id' => $this->bank->id])
            ->call('create')
            ->assertHasNoFormErrors();
        $asset = FixedAsset::firstOrFail();
        $this->assertEquals(6000, $this->balance('fixed_assets'));

        Livewire::test(ListFixedAssets::class)->callAction('depreciate', ['period_end' => '2027-07-31']);
        $this->assertEquals(250, $asset->fresh()->accumulatedDepreciation());
        $this->get("/admin/fixed-assets/{$asset->id}/edit")->assertOk()->assertSee('Locked: the asset has been posted to the books.');
        Livewire::test(ListFixedAssets::class)->callAction('pdf')->assertFileDownloaded('asset-register-2027-08-05.pdf');
        Livewire::test(ListFixedAssets::class)->callAction('csv')->assertFileDownloaded('asset-register-2027-08-05.csv');
        Livewire::test(ViewFixedAsset::class, ['record' => $asset->id])->callAction('dispose', ['on' => '2027-08-05', 'proceeds' => 0, 'reason' => 'Water damage']);
        $this->assertSame(FixedAsset::WRITTEN_OFF, $asset->fresh()->status);

        Livewire::test(ArrearsRegister::class)->assertSee($removed->company_name)
            ->callAction('pdf')->assertFileDownloaded('arrears-register-2027-08-05.pdf');
        Livewire::test(ArrearsRegister::class)->callAction('csv')->assertFileDownloaded('arrears-register-2027-08-05.csv');
        Livewire::test(ArrearsRegister::class)->callAction('writeOff', ['resolution' => 'BR-2027-20', 'on' => '2027-08-05'], ['profile' => $removed->id]);
        $this->assertNotNull(MembershipSubscription::where('business_profile_id', $removed->id)->value('written_off_at'));

        foreach (['/admin/fixed-assets', '/admin/fixed-assets?activeTab=insurance', '/admin/fixed-assets/create', "/admin/fixed-assets/{$asset->id}",
            '/admin/finance/arrears-register', '/admin/finance/arrears-register?applicants=1'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
