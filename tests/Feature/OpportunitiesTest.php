<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Thinker\JobModule\Actions\ApproveListing;
use Thinker\JobModule\Actions\ChangeApplicationStatus;
use Thinker\JobModule\Actions\SubmitListing;
use Thinker\JobModule\Actions\UpdateListing;
use Thinker\JobModule\Enums\ListingStatus;
use App\Filament\JobModule\JobListingResource;
use App\Filament\JobModule\Pages\CreateJobListing;
use App\Filament\JobModule\Pages\EditJobListing;
use App\Filament\JobModule\Pages\ListJobListings;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;

/** Opportunities run on thinker/laravel-job-module; these cover how LiVCCI wires it up. */
class OpportunitiesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private BusinessProfile $business;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');

        $this->admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        $this->member = User::factory()->create(['email_verified_at' => now()]);
        $this->business = BusinessProfile::factory()->approved()->create([
            'user_id' => $this->member->id, 'is_active' => true, 'company_name' => 'Zambezi Lodge',
        ]);
    }

    private function listing(array $overrides = [], bool $approve = true): JobListing
    {
        Filament::setCurrentPanel('member');
        $listing = app(SubmitListing::class)->handle($this->member, array_merge([
            'title' => 'Chef de Partie',
            'organization' => 'Zambezi Lodge',
            'opportunity_type' => 'job',
            'location' => 'Livingstone',
            'description' => '<p>Cook great food.</p>',
            'deadline' => today()->addDays(20)->toDateString(),
            'application_mode' => 'platform_form',
            'form_fields' => [['label' => 'Years of experience', 'type' => 'number', 'required' => true]],
            'document_requests' => [['label' => 'CV', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true]],
        ], $overrides));

        if ($approve) {
            Filament::setCurrentPanel('admin');
            app(ApproveListing::class)->handle($listing, $this->admin);
        }

        return $listing->fresh();
    }

    public function test_member_posts_from_the_portal_and_waits_for_approval(): void
    {
        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');

        Livewire::test(CreateJobListing::class)
            ->fillForm([
                'title' => 'Waiter', 'organization' => 'Zambezi Lodge', 'opportunity_type' => 'job',
                'application_mode' => 'email', 'application_email' => 'jobs@zambezi.test',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $listing = JobListing::where('title', 'Waiter')->sole();
        $this->assertSame(ListingStatus::PendingReview, $listing->status);
        $this->assertTrue($listing->isOwnedBy($this->member));

        $this->get('/opportunities')->assertOk()->assertDontSee('Waiter');
        $this->get("/opportunities/{$listing->slug}")->assertNotFound();
    }

    public function test_admin_approves_in_the_admin_panel_and_the_listing_goes_live(): void
    {
        $listing = $this->listing(approve: false);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
        Livewire::test(ListJobListings::class)->callTableAction('approve', $listing);

        $this->assertSame(ListingStatus::Published, $listing->fresh()->status);
        $this->get('/opportunities')->assertOk()->assertSee('Chef de Partie');
        $this->get("/opportunities/{$listing->slug}")->assertOk()
            ->assertSee('Zambezi Lodge')
            ->assertSee('Cook great food.');
    }

    public function test_an_admin_in_the_member_portal_sees_only_their_own_listings(): void
    {
        $this->listing();
        $this->actingAs($this->admin);

        Filament::setCurrentPanel('admin');
        $this->assertSame(1, JobListingResource::getEloquentQuery()->count());

        Filament::setCurrentPanel('member');
        $this->assertSame(0, JobListingResource::getEloquentQuery()->count());
    }

    public function test_only_members_with_a_business_can_post(): void
    {
        $jobs = app(\Thinker\JobModule\JobModule::class);

        $this->assertTrue($jobs->canPost($this->member));
        $this->assertTrue($jobs->canPost($this->admin));
        $this->assertFalse($jobs->canPost(User::factory()->create()));
    }

    public function test_editing_a_live_listing_sends_it_back_for_review(): void
    {
        $listing = $this->listing();
        Filament::setCurrentPanel('member');

        app(UpdateListing::class)->handle($listing, ['title' => 'Head Chef'], $this->member);

        $this->assertSame(ListingStatus::PendingReview, $listing->fresh()->status);
        $this->get('/opportunities')->assertDontSee('Head Chef');
    }

    public function test_expired_listings_leave_the_list_but_their_page_shows_closed(): void
    {
        $listing = $this->listing(['deadline' => today()->subDays(2)->toDateString()]);

        $this->get('/opportunities')->assertDontSee('Chef de Partie');
        $this->get("/opportunities/{$listing->slug}")->assertOk()
            ->assertInertia(fn ($page) => $page->where('opportunity.closed', true)->where('opportunity.apply.accepting', false));
    }

    public function test_applying_on_the_site_and_tracking_the_application(): void
    {
        $listing = $this->listing();

        $this->post("/opportunities/{$listing->slug}/apply", [
            'name' => 'Mwila Phiri', 'email' => 'mwila@example.com', 'phone' => '0977000000',
            'answers' => ['years_of_experience' => 4],
            'documents' => ['cv' => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf')],
        ])->assertRedirect("/opportunities/{$listing->slug}")->assertSessionHas('application_reference');

        $application = JobApplication::sole();
        $this->assertStringStartsWith('LIV-', $application->reference_code);
        $this->assertSame(1, $application->documents()->count());
        $this->assertSame(session('application_reference'), $application->reference_code);

        // Wrong email: nothing found.
        $this->get('/opportunities/track?' . http_build_query(['code' => $application->reference_code, 'email' => 'other@example.com']))
            ->assertOk()->assertInertia(fn ($page) => $page->where('searched', true)->where('result', null));

        Filament::setCurrentPanel('member');
        app(ChangeApplicationStatus::class)->handle($application, 'shortlisted', $this->member, ['notify_applicant' => false]);

        $this->get('/opportunities/track?' . http_build_query(['code' => $application->reference_code, 'email' => 'MWILA@example.com']))
            ->assertOk()->assertInertia(fn ($page) => $page
                ->where('result.status', 'shortlisted')
                ->where('result.listing.title', 'Chef de Partie')
                ->missing('result.reviewer_notes'));
    }

    public function test_application_rules_come_from_the_listing(): void
    {
        $listing = $this->listing();

        $this->post("/opportunities/{$listing->slug}/apply", ['name' => 'No CV', 'email' => 'nocv@example.com'])
            ->assertSessionHasErrors(['answers.years_of_experience', 'documents.cv']);

        $this->assertSame(0, JobApplication::count());
    }

    public function test_email_and_external_listings_link_out_instead(): void
    {
        $email = $this->listing(['title' => 'Driver', 'application_mode' => 'email', 'application_email' => 'hr@zambezi.test']);
        $external = $this->listing(['title' => 'Accountant', 'application_mode' => 'external_link', 'external_url' => 'https://careers.example.com/1']);

        $this->get("/opportunities/{$email->slug}")->assertInertia(fn ($page) => $page
            ->where('opportunity.apply.mode', 'email')
            ->where('opportunity.apply.accepting', false)
            ->where('opportunity.apply.email_href', fn ($href) => str_starts_with($href, 'mailto:hr@zambezi.test?subject=')));

        $this->get("/opportunities/{$external->slug}")->assertInertia(fn ($page) => $page
            ->where('opportunity.apply.external_url', 'https://careers.example.com/1'));

        $this->post("/opportunities/{$email->slug}/apply", ['name' => 'X', 'email' => 'x@example.com'])->assertSessionHasErrors('listing');
    }

    public function test_listing_shows_the_posting_business_and_strips_unsafe_html(): void
    {
        $listing = $this->listing(['description' => '<p>Hello</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>']);

        $this->get("/opportunities/{$listing->slug}")->assertInertia(fn ($page) => $page
            ->where('opportunity.business.name', 'Zambezi Lodge')
            ->where('opportunity.description_html', fn ($html) => str_contains($html, '<p>Hello</p>')
                && ! str_contains($html, '<script') && ! str_contains($html, 'javascript:')));
    }

    public function test_several_languages_are_saved_as_one_answer(): void
    {
        $listing = $this->listing([
            'form_fields' => [['label' => 'Languages you speak', 'type' => 'text', 'required' => true]],
            'document_requests' => [],
        ]);

        $this->post("/opportunities/{$listing->slug}/apply", [
            'name' => 'Chanda Mwale', 'email' => 'chanda@example.com',
            'answers' => ['languages_you_speak' => 'Bemba (Zambia), Tonga (Zambia), English, Swahili'],
        ])->assertSessionHasNoErrors();

        $answer = collect(JobApplication::sole()->answers)->firstWhere('key', 'languages_you_speak');
        $this->assertSame('Bemba (Zambia), Tonga (Zambia), English, Swahili', $answer['value']);
    }

    public function test_the_language_list_covers_the_quick_picks(): void
    {
        $languages = collect(json_decode(file_get_contents(public_path('data/languages.json')), true))->pluck(1);

        $this->assertGreaterThan(7000, $languages->count());
        foreach (['Bemba (Zambia)', 'Nyanja (Chichewa)', 'Tonga (Zambia)', 'Lozi', 'Kaonde', 'English', 'French', 'German', 'Spanish', 'Mandarin Chinese', 'Swahili'] as $name) {
            $this->assertContains($name, $languages, "$name is in the list");
        }
    }

    public function test_member_uploads_a_cover_picture_and_changing_it_needs_approval_again(): void
    {
        Storage::fake('public');
        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');

        Livewire::test(CreateJobListing::class)
            ->fillForm([
                'title' => 'Barista', 'organization' => 'Zambezi Lodge', 'opportunity_type' => 'job',
                'application_mode' => 'email', 'application_email' => 'jobs@zambezi.test',
                'image_path' => UploadedFile::fake()->image('cafe.jpg', 1200, 675),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $listing = JobListing::where('title', 'Barista')->sole();
        $this->assertNotNull($listing->image_path);
        Storage::disk('public')->assertExists($listing->image_path);

        Filament::setCurrentPanel('admin');
        app(ApproveListing::class)->handle($listing, $this->admin);
        $this->get("/opportunities/{$listing->slug}")->assertInertia(fn ($page) => $page
            ->where('opportunity.image_url', fn ($url) => str_ends_with($url, $listing->image_path)));

        // Only the picture changes: the live listing goes back for review.
        Filament::setCurrentPanel('member');
        Livewire::test(EditJobListing::class, ['record' => $listing->getKey()])
            ->fillForm(['image_path' => [UploadedFile::fake()->image('new.jpg', 1200, 675)]])
            ->call('save')
            ->assertHasNoFormErrors();

        $oldImage = $listing->image_path;
        $listing->refresh();
        $this->assertSame(ListingStatus::PendingReview, $listing->status);
        $this->assertNotSame($oldImage, $listing->image_path);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($listing->image_path);
        $this->get('/opportunities')->assertDontSee('Barista');
    }

    public function test_listings_without_a_picture_get_a_photo_for_their_type(): void
    {
        $job = $this->listing();
        $tender = $this->listing(['title' => 'Supply of uniforms', 'opportunity_type' => 'tender']);

        $this->get('/opportunities')->assertInertia(fn ($page) => $page
            ->where('opportunities.0.image_url', fn ($url) => str_starts_with($url, 'https://images.unsplash.com/'))
            ->where('opportunities.1.image_url', fn ($url) => str_starts_with($url, 'https://images.unsplash.com/')));

        $this->assertNotSame(\App\Support\OpportunityImages::url($job), \App\Support\OpportunityImages::url($tender));
    }

    public function test_earlier_opportunities_are_moved_into_job_listings(): void
    {
        DB::table('opportunities')->insert([
            ['slug' => 'old-tender-abc12', 'title' => 'Old Tender', 'type' => 'tender', 'organisation' => 'Zambezi Lodge',
                'description' => "Line one.\n\nLine two.", 'apply_url' => 'https://example.com/tender', 'apply_email' => null,
                'status' => 'approved', 'submitted_by' => $this->member->id, 'reviewed_by' => $this->admin->id,
                'reviewed_at' => now(), 'deadline' => today()->addDays(5), 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'pending-job-xyz98', 'title' => 'Pending Job', 'type' => 'job', 'organisation' => 'Zambezi Lodge',
                'description' => 'Details', 'apply_url' => null, 'apply_email' => 'a@b.test',
                'status' => 'pending', 'submitted_by' => $this->member->id, 'reviewed_by' => null,
                'reviewed_at' => null, 'deadline' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $migration = require database_path('migrations/2026_12_15_100000_move_opportunities_to_job_listings.php');
        $migration->up();
        $migration->up(); // safe to run twice

        $tender = JobListing::where('slug', 'old-tender-abc12')->sole();
        $this->assertSame(ListingStatus::Published, $tender->status);
        $this->assertSame('tender', $tender->opportunity_type);
        $this->assertSame('https://example.com/tender', $tender->external_url);
        $this->assertSame("<p>Line one.</p>\n<p>Line two.</p>", $tender->description);
        $this->assertTrue($tender->isOwnedBy($this->member));

        $this->assertSame(ListingStatus::PendingReview, JobListing::where('slug', 'pending-job-xyz98')->sole()->status);
        $this->get('/opportunities/old-tender-abc12')->assertOk()->assertSee('Old Tender');
    }
}
