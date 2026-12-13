<?php

namespace Tests\Feature;

use App\Filament\Member\Resources\MyOpportunityResource\Pages\CreateMyOpportunity;
use App\Filament\Member\Resources\MyOpportunityResource\Pages\EditMyOpportunity;
use App\Filament\Member\Resources\MyOpportunityResource\Pages\ListMyOpportunities;
use App\Filament\Resources\Opportunities\Pages\CreateOpportunity;
use App\Mail\OpportunityReviewedMail;
use App\Models\BusinessProfile;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\OpportunityReviewService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Members post opportunities; an admin approves them before they show on /opportunities. */
class OpportunitiesTest extends TestCase
{
    use RefreshDatabase;

    private User $member;
    private User $admin;
    private BusinessProfile $business;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->member = User::factory()->create(['email_verified_at' => now()]);
        $this->admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        $this->business = BusinessProfile::factory()->create(['user_id' => $this->member->id, 'company_name' => 'Zambezi Trading Ltd']);
    }

    private function submit(array $overrides = []): Opportunity
    {
        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');

        Livewire::test(CreateMyOpportunity::class)
            ->fillForm(array_merge([
                'type' => 'job',
                'title' => 'Sales Assistant',
                'business_profile_id' => $this->business->id,
                'location' => 'Livingstone',
                'description' => "Join our team.\n\nRequirements: Grade 12.",
                'deadline' => now()->addDays(20)->toDateString(),
                'apply_email' => 'jobs@zambezi.test',
            ], $overrides))
            ->call('create')
            ->assertHasNoFormErrors();

        return Opportunity::latest('id')->firstOrFail();
    }

    public function test_member_submission_waits_for_approval(): void
    {
        $opportunity = $this->submit();

        $this->assertSame(Opportunity::STATUS_PENDING, $opportunity->status);
        $this->assertSame('Zambezi Trading Ltd', $opportunity->organisation);
        $this->assertSame($this->member->id, $opportunity->submitted_by);

        $this->get('/opportunities')->assertInertia(fn ($page) => $page->component('Opportunities/Index')->has('opportunities', 0));
        $this->get("/opportunities/{$opportunity->slug}")->assertNotFound();
    }

    public function test_approval_publishes_and_emails_the_member(): void
    {
        $opportunity = $this->submit();

        app(OpportunityReviewService::class)->approve($opportunity, $this->admin);

        $this->get('/opportunities')->assertInertia(fn ($page) => $page->has('opportunities', 1)
            ->where('opportunities.0.title', 'Sales Assistant')
            ->where('opportunities.0.apply_href', 'mailto:jobs@zambezi.test')
            ->missing('opportunities.0.submitted_by'));
        $this->get("/opportunities/{$opportunity->slug}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('Opportunities/Show')->where('opportunity.business.slug', $this->business->slug));

        Mail::assertSent(OpportunityReviewedMail::class, fn ($mail) => $mail->hasTo($this->member->email)
            && $mail->opportunity->status === Opportunity::STATUS_APPROVED);
    }

    public function test_rejection_keeps_it_hidden_and_sends_the_reason(): void
    {
        $opportunity = $this->submit();

        app(OpportunityReviewService::class)->reject($opportunity, 'Please add the salary range.', $this->admin);

        $this->assertSame('Please add the salary range.', $opportunity->fresh()->rejection_reason);
        $this->get("/opportunities/{$opportunity->slug}")->assertNotFound();
        Mail::assertSent(OpportunityReviewedMail::class, fn ($mail) => $mail->opportunity->rejection_reason === 'Please add the salary range.');
    }

    public function test_editing_a_live_post_sends_it_back_for_review(): void
    {
        $opportunity = $this->submit();
        app(OpportunityReviewService::class)->approve($opportunity, $this->admin);

        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');
        Livewire::test(EditMyOpportunity::class, ['record' => $opportunity->getRouteKey()])
            ->fillForm(['title' => 'Senior Sales Assistant'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $opportunity->fresh();
        $this->assertSame(Opportunity::STATUS_PENDING, $fresh->status);
        $this->assertNull($fresh->reviewed_at);
        $this->get("/opportunities/{$opportunity->slug}")->assertNotFound();
    }

    public function test_an_apply_link_or_email_is_required(): void
    {
        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');

        Livewire::test(CreateMyOpportunity::class)
            ->fillForm(['type' => 'job', 'title' => 'No way to apply', 'business_profile_id' => $this->business->id, 'description' => 'x'])
            ->call('create')
            ->assertHasFormErrors(['apply_url' => 'required_without', 'apply_email' => 'required_without']);
    }

    public function test_member_cannot_post_for_someone_elses_business(): void
    {
        $other = BusinessProfile::factory()->create();
        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');

        Livewire::test(CreateMyOpportunity::class)
            ->fillForm(['type' => 'job', 'title' => 'Hijack', 'business_profile_id' => $other->id, 'description' => 'x', 'apply_email' => 'a@b.test'])
            ->call('create')
            ->assertHasFormErrors(['business_profile_id']);

        $this->assertSame(0, Opportunity::count());
    }

    public function test_expired_posts_are_hidden(): void
    {
        $opportunity = Opportunity::create(['title' => 'Old bursary', 'type' => 'scholarship', 'organisation' => 'LiVCCI',
            'description' => 'x', 'apply_url' => 'https://example.com', 'status' => Opportunity::STATUS_APPROVED,
            'deadline' => now()->subDay()->toDateString()]);

        $this->get('/opportunities')->assertInertia(fn ($page) => $page->has('opportunities', 0));
        $this->get("/opportunities/{$opportunity->slug}")->assertNotFound();
    }

    public function test_members_only_see_their_own_posts(): void
    {
        $mine = $this->submit();
        $theirs = Opportunity::create(['title' => 'Not mine', 'type' => 'job', 'organisation' => 'Other', 'description' => 'x',
            'apply_email' => 'x@y.test', 'submitted_by' => $this->admin->id]);

        $this->actingAs($this->member);
        Filament::setCurrentPanel('member');
        Livewire::test(ListMyOpportunities::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
        $this->get("/dashboard/my-opportunities/{$theirs->id}/edit")->assertNotFound();
    }

    public function test_admin_posts_go_live_immediately_without_an_email(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(CreateOpportunity::class)
            ->fillForm(['type' => 'scholarship', 'title' => 'LiVCCI Youth Bursary', 'organisation' => 'LiVCCI',
                'description' => 'Bursary details.', 'apply_url' => 'https://livcci.test/bursary'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Opportunity::firstOrFail()->isPublished());
        Mail::assertNothingSent();
    }
}
