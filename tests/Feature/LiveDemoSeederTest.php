<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\User;
use Database\Seeders\ChamberContentSeeder;
use Database\Seeders\LiveDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Thinker\JobModule\Models\JobListing;

class LiveDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_starter_content_and_can_run_twice(): void
    {
        putenv('SEED_ADMIN_EMAIL=owner@livcci.test');
        putenv('SEED_ADMIN_PASSWORD=Secret-pass-123');

        try {
            $this->seed(ChamberContentSeeder::class);
            $this->seed(LiveDemoSeeder::class);
            $this->seed(LiveDemoSeeder::class);
        } finally {
            putenv('SEED_ADMIN_EMAIL');
            putenv('SEED_ADMIN_PASSWORD');
        }

        $admin = User::where('email', 'owner@livcci.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Secret-pass-123', $admin->password));

        $sectors = array_keys(config('industries.sectors'));
        $this->assertSame(count($sectors), BusinessProfile::count());
        $this->assertEqualsCanonicalizing($sectors, BusinessProfile::pluck('industry_sector')->all());

        $this->assertEqualsCanonicalizing(['Expo', 'Workshop', 'Meeting', 'News'], ChamberEvent::pluck('type')->all());
        $job = JobListing::published()->sole();
        $this->assertSame('job', $job->opportunity_type);
        $this->get('/opportunities')->assertOk()->assertSee('Front Office Supervisor');
        $this->get('/opportunities/' . $job->slug)->assertOk()->assertSee('Front Office Supervisor');
        $this->get('/news')->assertOk();
        $this->get('/directory')->assertOk()->assertSee('Mukuni Crafts Cooperative');
    }
}
