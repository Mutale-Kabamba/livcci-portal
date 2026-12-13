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

        $this->assertEqualsCanonicalizing(['Expo', 'Workshop', 'Meeting', 'News', 'Forum'], ChamberEvent::pluck('type')->all());
        $this->assertSame(3, ChamberEvent::where('kind', ChamberEvent::KIND_CHAMBER)->count());
        $this->assertSame(1, ChamberEvent::where('kind', ChamberEvent::KIND_PARTNER)->count());
        $this->assertSame(5, \App\Models\EventTicketType::count(), 'ticket types are created once');
        $this->get('/events')->assertOk();
        foreach (ChamberEvent::events()->get() as $event) {
            $this->get('/events/' . $event->slug)->assertOk();
        }
        $this->assertTrue(ChamberEvent::where('type', 'Expo')->first()->isRsvpOpen());
        $jobs = JobListing::published()->get();
        $this->assertEqualsCanonicalizing(['Front Office Supervisor', 'Licensed Tour Guide (Seasonal)'], $jobs->pluck('title')->all());
        foreach ($jobs as $job) {
            $this->assertTrue($job->isAcceptingApplications(), "{$job->title} takes applications on the platform");
            $this->assertNotEmpty($job->formSchema()->documents);
            $this->get('/opportunities/' . $job->slug)->assertOk()->assertSee($job->title);
        }
        $this->get('/opportunities')->assertOk()->assertSee('Front Office Supervisor');
        $this->get('/news')->assertOk();
        $this->get('/directory')->assertOk()->assertSee('Mukuni Crafts Cooperative');
    }

    public function test_an_email_based_sample_job_is_switched_to_platform_applications(): void
    {
        $old = new JobListing([
            'title' => 'Front Office Supervisor', 'slug' => 'front-office-supervisor-abc12', 'opportunity_type' => 'job',
            'application_mode' => 'email', 'application_email' => 'hr@example.com',
        ]);
        $old->status = 'published';
        $old->save();

        $this->seed(\Database\Seeders\LiveDemoSeeder::class);

        $job = $old->fresh();
        $this->assertSame('front-office-supervisor-abc12', $job->slug, 'Shared links keep working');
        $this->assertTrue($job->isAcceptingApplications());
        $this->assertNull($job->application_email);
        $this->assertSame(1, JobListing::where('title', 'Front Office Supervisor')->count());
    }
}
