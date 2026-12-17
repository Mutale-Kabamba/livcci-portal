<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventTicketType;
use App\Models\MembershipTier;
use App\Models\PortalDocument;
use App\Models\User;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventEligibility;
use Database\Seeders\ChamberContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Thinker\JobModule\JobModule;
use Thinker\JobModule\Models\JobListing;

class TierEntitlementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChamberContentSeeder::class);
    }

    public function test_five_named_tiers_are_seeded_with_entitlements(): void
    {
        $expected = [
            'tier-0' => ['Tier 0: Associate / Member', 300.0, 1, 1, 'standard'],
            'tier-1' => ['Tier 1: Enterprise Basic / MSME', 600.0, 2, 2, 'standard'],
            'tier-2' => ['Tier 2: Enterprise Standard / Professional', 1200.0, 4, 5, 'featured'],
            'tier-3' => ['Tier 3: Enterprise Prime / Corporate', 2700.0, 8, null, 'anchor'],
            'tier-4' => ['Tier 4: Institutional Affiliate', 1800.0, 3, null, 'partner'],
        ];

        foreach ($expected as $code => [$name, $fee, $delegates, $opportunities, $placement]) {
            $tier = MembershipTier::where('code', $code)->firstOrFail();
            $this->assertSame($name, $tier->name);
            $this->assertSame($fee, (float) $tier->annual_fee);
            $this->assertSame($delegates, $tier->max_event_delegates);
            $this->assertSame($opportunities, $tier->max_active_opportunities);
            $this->assertSame($placement, $tier->directory_placement);
        }
    }

    private function makeProfile(User $user, string $name, MembershipTier $tier): BusinessProfile
    {
        return BusinessProfile::create([
            'user_id' => $user->id,
            'company_name' => $name,
            'industry_sector' => 'IT & Creative Media',
            'member_type' => $tier->class_label,
            'member_category' => $tier->option_label,
            'tpin' => '1000' . random_int(100000, 999999),
            'short_description' => 'Test business profile',
            'contact_email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'phone' => '+260977000001',
            'address' => 'Livingstone',
            'membership_tier_id' => $tier->id,
            'membership_class' => $tier->class,
            'status' => 'approved',
            'is_active' => true,
            'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
            'standing' => BusinessProfile::STANDING_GOOD,
        ]);
    }

    public function test_event_delegation_cap_uses_tier_limit_when_event_has_no_override(): void
    {
        $tier0 = MembershipTier::where('code', 'tier-0')->firstOrFail();
        $user = User::factory()->create();
        $profile = $this->makeProfile($user, 'Solo Consultant Ltd', $tier0);

        $event = ChamberEvent::create([
            'title' => 'Quarterly Networking Mixer',
            'type' => 'Event',
            'description' => 'Networking event',
            'venue' => 'Livingstone',
            'kind' => ChamberEvent::KIND_CHAMBER,
            'audience' => ChamberEvent::AUDIENCE_MEMBERS,
            'rsvp_status' => ChamberEvent::RSVP_OPEN,
            'starts_at' => now()->addWeek(),
            'per_business_limit' => null,
        ]);

        $ticket = EventTicketType::create([
            'chamber_event_id' => $event->id,
            'name' => 'Member Pass',
            'price' => 0,
        ]);

        $checkout = app(EventCheckoutService::class);

        // Tier 0 allows 1 delegate: requesting 2 should fail.
        try {
            $checkout->start(
                event: $event,
                buyer: ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
                lines: [[
                    'ticket_type_id' => $ticket->id,
                    'attendees' => [
                        ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
                        ['name' => 'Extra Guest', 'email' => 'guest@example.com'],
                    ],
                ]],
                user: $user,
                business: $profile,
            );
            $this->fail('Expected ValidationException when exceeding Tier 0 delegate cap.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('allows up to 1 delegate seat(s)', $e->errors()['lines'][0]);
        }

        // Requesting 1 delegate succeeds.
        $order = $checkout->start(
            event: $event,
            buyer: ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
            lines: [[
                'ticket_type_id' => $ticket->id,
                'attendees' => [['name' => 'Jane Doe', 'email' => 'jane@example.com']],
            ]],
            user: $user,
            business: $profile,
        );

        $this->assertCount(1, $order->tickets);
    }

    public function test_ticket_type_can_be_restricted_to_specific_tiers(): void
    {
        $tier0 = MembershipTier::where('code', 'tier-0')->firstOrFail();
        $tier1 = MembershipTier::where('code', 'tier-1')->firstOrFail();

        $u0 = User::factory()->create();
        $p0 = $this->makeProfile($u0, 'Freelancer One', $tier0);

        $u1 = User::factory()->create();
        $p1 = $this->makeProfile($u1, 'MSME Shop', $tier1);

        $event = ChamberEvent::create([
            'title' => 'Livingstone EXPO',
            'type' => 'Event',
            'description' => 'Annual EXPO',
            'venue' => 'Livingstone',
            'kind' => ChamberEvent::KIND_CHAMBER,
            'audience' => ChamberEvent::AUDIENCE_PUBLIC,
            'rsvp_status' => ChamberEvent::RSVP_OPEN,
            'starts_at' => now()->addWeek(),
        ]);

        $msmeBooth = EventTicketType::create([
            'chamber_event_id' => $event->id,
            'name' => 'Subsidized MSME Booth',
            'price' => 250,
            'audience_restriction' => EventTicketType::RESTRICT_TIERS,
            'eligible_tier_ids' => [$tier1->id],
        ]);

        $eligibility = app(EventEligibility::class);

        $this->assertNotNull($eligibility->typeReason($msmeBooth, $event, $u0, $p0));
        $this->assertNull($eligibility->typeReason($msmeBooth, $event, $u1, $p1));
    }

    public function test_portal_document_tier_gating_and_public_filtering(): void
    {
        $tier1 = MembershipTier::where('code', 'tier-1')->firstOrFail();
        $tier2 = MembershipTier::where('code', 'tier-2')->firstOrFail();

        $doc = PortalDocument::create([
            'title' => 'Commercial BDS Bankable Proposal Kit',
            'scope' => 'chamber',
            'category' => 'Form',
            'file_path' => 'portal-documents/bds-kit.pdf',
            'is_public' => true,
            'show_on_website' => true,
            'eligible_tier_ids' => [$tier2->id],
        ]);

        $this->assertFalse($doc->isAccessibleByTierIds([$tier1->id]));
        $this->assertTrue($doc->isAccessibleByTierIds([$tier2->id]));

        // Tier-restricted documents must not appear on the public Publications page.
        $response = $this->get(route('publications'));
        $response->assertOk();
        $response->assertDontSee('Commercial BDS Bankable Proposal Kit');
    }

    public function test_opportunity_posting_respects_tier_quota(): void
    {
        $tier0 = MembershipTier::where('code', 'tier-0')->firstOrFail();
        $user = User::factory()->create();
        $this->makeProfile($user, 'Solo Studio', $tier0);

        $jobs = app(JobModule::class);
        $this->assertTrue($jobs->canPost($user));

        JobListing::create([
            'owner_type' => $user->getMorphClass(),
            'owner_id' => $user->id,
            'title' => 'Junior Graphic Designer',
            'slug' => 'junior-graphic-designer',
            'description' => '<p>Role description</p>',
            'opportunity_type' => 'job',
            'organization' => 'Solo Studio',
            'status' => 'published',
            'application_mode' => 'email',
            'application_email' => 'hr@solo.test',
        ]);

        // Tier 0 allows 1 active listing; after creating 1, posting is capped.
        $this->assertFalse($jobs->canPost($user));
    }

    public function test_business_profile_harmonises_type_class_and_category_from_tier(): void
    {
        $tier1 = MembershipTier::where('code', 'tier-1')->firstOrFail();
        $tier4 = MembershipTier::where('code', 'tier-4')->firstOrFail();
        $user = User::factory()->create();

        $profile = $this->makeProfile($user, 'Livingstone Tourism Association', $tier1);
        $this->assertSame('Chamber Member', $profile->member_type);
        $this->assertSame(MembershipTier::CLASS_CHAMBER, $profile->membership_class);
        $this->assertSame($tier1->option_label, $profile->member_category);

        // Switching to Tier 4 automatically harmonises member_type, membership_class, and member_category.
        $profile->update(['membership_tier_id' => $tier4->id]);
        $profile->refresh();

        $this->assertSame('Institutional Affiliate', $profile->member_type);
        $this->assertSame(MembershipTier::CLASS_ASSOCIATE, $profile->membership_class);
        $this->assertSame($tier4->option_label, $profile->member_category);
    }
}
