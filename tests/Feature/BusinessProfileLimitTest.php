<?php

namespace Tests\Feature;

use App\Filament\Member\Resources\MyBusinessResource\Pages\ListMyBusinesses;
use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Models\User;
use Database\Seeders\ChamberContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessProfileLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChamberContentSeeder::class);
    }

    private function tier(string $code): MembershipTier
    {
        return MembershipTier::where('code', $code)->firstOrFail();
    }

    private function ownerWith(string $code, int $count): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        BusinessProfile::factory()->count($count)->create([
            'user_id' => $user->id,
            'membership_tier_id' => $this->tier($code)->id,
        ]);

        return $user;
    }

    public function test_each_tier_carries_its_business_allowance(): void
    {
        $this->assertSame(
            ['tier-0' => 1, 'tier-1' => 2, 'tier-2' => 3, 'tier-3' => 4, 'tier-4' => 1],
            MembershipTier::whereIn('code', ['tier-0', 'tier-1', 'tier-2', 'tier-3', 'tier-4'])
                ->orderBy('code')->pluck('max_business_profiles', 'code')->all(),
        );
    }

    public function test_account_limit_follows_its_highest_tier(): void
    {
        $fresh = User::factory()->create();
        $this->assertSame(1, BusinessProfile::profileLimitFor($fresh->id));
        $this->assertTrue(BusinessProfile::canAddProfile($fresh->id));

        $this->assertFalse(BusinessProfile::canAddProfile($this->ownerWith('tier-0', 1)->id));
        $this->assertFalse(BusinessProfile::canAddProfile($this->ownerWith('tier-4', 1)->id));
        $this->assertTrue(BusinessProfile::canAddProfile($this->ownerWith('tier-1', 1)->id));
        $this->assertFalse(BusinessProfile::canAddProfile($this->ownerWith('tier-1', 2)->id));
        $this->assertTrue(BusinessProfile::canAddProfile($this->ownerWith('tier-3', 3)->id));
        $this->assertFalse(BusinessProfile::canAddProfile($this->ownerWith('tier-3', 4)->id));

        $mixed = $this->ownerWith('tier-0', 1);
        BusinessProfile::factory()->create(['user_id' => $mixed->id, 'membership_tier_id' => $this->tier('tier-3')->id]);
        $this->assertSame(4, BusinessProfile::profileLimitFor($mixed->id));
    }

    public function test_register_button_is_hidden_once_the_limit_is_reached(): void
    {
        Filament::setCurrentPanel('member');

        $this->actingAs($this->ownerWith('tier-1', 1));
        Livewire::test(ListMyBusinesses::class)->assertActionVisible('registerBusiness');

        $this->actingAs($this->ownerWith('tier-4', 1));
        Livewire::test(ListMyBusinesses::class)->assertActionHidden('registerBusiness');
    }
}
