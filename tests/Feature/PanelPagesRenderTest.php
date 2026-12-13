<?php

namespace Tests\Feature;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\Invoice;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Renders every admin/member list, view, create and edit page with sample data. */
class PanelPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private BusinessProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        $tier = MembershipTier::create(['class' => 'chamber', 'code' => 'chamber-a', 'name' => 'Category A', 'employee_band' => 'Up to 10 employees', 'annual_fee' => 1800, 'is_active' => true]);
        $this->profile = BusinessProfile::factory()->approved()->create([
            'user_id' => $this->admin->id, 'membership_tier_id' => $tier->id, 'annual_fee' => 1800, 'total_paid' => 900,
            'business_activities' => ['Tours', 'Catering'], 'social_links' => ['facebook' => 'https://facebook.com/x'],
        ]);
        $invoice = Invoice::create(['profile_id' => $this->profile->id, 'amount' => 1800, 'status' => 'Partially Paid', 'invoice_number' => 'INV-2026-001', 'due_date' => now()->subDay()->toDateString()]);
        BusinessPayment::create(['profile_id' => $this->profile->id, 'invoice_id' => $invoice->id, 'amount' => 900, 'payment_method' => 'Cash', 'gateway' => 'manual', 'status' => 'verified', 'reference' => 'R1', 'payment_date' => now()->toDateString()]);
        ChamberEvent::create(['title' => 'Expo', 'type' => 'Expo', 'event_date' => now()->addWeek(), 'description' => 'An expo.']);
        Setting::create(['key' => 'membership.registration_fee', 'value' => '100']);
        SiteContent::create(['page' => 'about', 'section' => 'hero', 'content' => ['title' => 'About us', 'items' => ['a', 'b']]]);
    }

    public function test_admin_pages_render(): void
    {
        $models = [
            'business-profiles' => $this->profile,
            'invoices' => Invoice::first(),
            // Approved payments are locked (see below); pages are checked with one awaiting approval.
            'business-payments' => BusinessPayment::create(['profile_id' => $this->profile->id, 'amount' => 100, 'payment_method' => 'Bank Deposit', 'gateway' => 'manual', 'status' => 'pending_verification', 'reference' => 'R2', 'payment_date' => now()->toDateString()]),
            'chamber-events' => ChamberEvent::first(),
            'users' => $this->admin,
            'settings' => Setting::first(),
            'site-contents' => SiteContent::first(),
        ];

        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk();

        foreach ($models as $slug => $record) {
            foreach (["/admin/$slug", "/admin/$slug/create", "/admin/$slug/{$record->getKey()}", "/admin/$slug/{$record->getKey()}/edit"] as $url) {
                $response = $this->get($url);
                $this->assertSame(200, $response->status(), "$url returned {$response->status()}");
            }
        }

        $this->get('/admin/business-payments/' . BusinessPayment::where('status', 'verified')->value('id') . '/edit')->assertForbidden();

        foreach (['membership-tiers', 'board-members', 'committees', 'strategic-pillars', 'job-listings', 'statements'] as $slug) {
            $this->get("/admin/$slug")->assertOk();
            $this->get("/admin/$slug/create")->assertOk();
        }

        $this->get('/admin/job-applications')->assertOk();

        $statement = \App\Models\Statement::create(['kind' => 'leader', 'name' => 'A Leader', 'message' => 'Hello members.']);
        $this->get("/admin/statements/{$statement->id}/edit")->assertOk();
    }

    public function test_member_pages_render(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        BusinessProfile::factory()->approved()->create(['user_id' => $member->id, 'is_active' => true]);
        $this->actingAs($member);

        $own = BusinessProfile::where('user_id', $member->id)->first();
        ChamberEvent::create(['title' => 'Expo', 'type' => 'Expo', 'event_date' => now()->addWeek(), 'description' => 'An expo.']);

        \Filament\Facades\Filament::setCurrentPanel('member');
        $mine = app(\Thinker\JobModule\Actions\SubmitListing::class)->handle($member, [
            'title' => 'Sales Assistant', 'organization' => $own->company_name, 'description' => '<p>Details.</p>',
            'application_mode' => 'email', 'application_email' => 'jobs@example.com',
        ]);

        foreach (['/dashboard/job-listings', '/dashboard/job-listings/create', "/dashboard/job-listings/{$mine->id}/edit", '/dashboard/job-applications', '/dashboard', '/dashboard/my-businesses', "/dashboard/my-businesses/{$own->id}", "/dashboard/my-businesses/{$own->id}/edit",
            '/dashboard/member-directory', "/dashboard/member-directory/{$own->id}", '/dashboard/chamber-events', '/dashboard/my-payments',
            '/dashboard/membership-tiers', '/dashboard/strategic-goals', '/dashboard/chamber-leadership', '/dashboard/about-livcci'] as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->status(), "$url returned {$response->status()}");
        }
    }

    public function test_table_search_and_form_saves(): void
    {
        $this->actingAs($this->admin);
        \Filament\Facades\Filament::setCurrentPanel('admin');

        \Livewire\Livewire::test(\App\Filament\Resources\BusinessProfiles\Pages\ListBusinessProfiles::class)
            ->searchTable($this->profile->company_name)
            ->assertCanSeeTableRecords([$this->profile]);

        \Livewire\Livewire::test(\App\Filament\Resources\Invoices\Pages\ListInvoices::class)
            ->searchTable('INV-2026')
            ->assertCanSeeTableRecords(Invoice::all());

        // Editing a user without a password keeps the existing one.
        $hash = $this->admin->password;
        \Livewire\Livewire::test(\App\Filament\Resources\Users\Pages\EditUser::class, ['record' => $this->admin->getKey()])
            ->fillForm(['name' => 'Renamed Admin', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Renamed Admin', $this->admin->fresh()->name);
        $this->assertSame($hash, $this->admin->fresh()->password);

        // Site content JSON round-trips as an array.
        $content = SiteContent::first();
        \Livewire\Livewire::test(\App\Filament\Resources\SiteContents\Pages\EditSiteContent::class, ['record' => $content->getKey()])
            ->fillForm(['content' => '{"title": "New title", "items": ["a"]}'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['title' => 'New title', 'items' => ['a']], $content->fresh()->content);

        \Livewire\Livewire::test(\App\Filament\Resources\SiteContents\Pages\EditSiteContent::class, ['record' => $content->getKey()])
            ->fillForm(['content' => '{not json'])
            ->call('save')
            ->assertHasFormErrors(['content']);

        // Business profile edit form saves.
        \Livewire\Livewire::test(\App\Filament\Resources\BusinessProfiles\Pages\EditBusinessProfile::class, ['record' => $this->profile->getKey()])
            ->fillForm(['company_name' => 'Edited Co'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Edited Co', $this->profile->fresh()->company_name);
        $this->assertSame(['Tours', 'Catering'], $this->profile->fresh()->business_activities);
    }

    public function test_member_event_search_works(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($member);
        \Filament\Facades\Filament::setCurrentPanel('member');
        $event = ChamberEvent::first();

        \Livewire\Livewire::test(\App\Filament\Member\Resources\ChamberEventResource\Pages\ListChamberEvents::class)
            ->searchTable('Expo')
            ->assertCanSeeTableRecords([$event]);
    }
}
