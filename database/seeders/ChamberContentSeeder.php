<?php

namespace Database\Seeders;

use App\Models\BoardMember;
use App\Models\BusinessProfile;
use App\Models\Committee;
use App\Models\MembershipSubscription;
use App\Models\MembershipTier;
use App\Models\PortalDocument;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\Statement;
use App\Models\StrategicPillar;
use App\Support\StrategicPlanDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds chamber content from the LivCCI Strategic Plan 2027–2030 and Constitution (2026).
 * Idempotent: safe to run repeatedly. Board members and tiers are only created if missing,
 * so admin edits made in Filament are never overwritten.
 */
class ChamberContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
        $this->seedTiers();
        $this->seedSiteContent();
        $this->seedPillars();
        $this->seedBoard();
        $this->seedCommittees();
        $this->seedStatements();
        $this->seedGovernanceDocuments();
        $this->linkExistingMembers();
    }

    private function seedSettings(): void
    {
        $defaults = [
            'membership.registration_fee' => '100',
            'membership.reinstatement_fee' => '0',
            'membership.activation_threshold' => '0.5',
            'strategic_plan.period' => '2027–2030',
            'strategic_plan.self_funding_target' => '45',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function seedTiers(): void
    {
        $tiers = [
            [
                'code' => 'tier-0',
                'class' => MembershipTier::CLASS_CHAMBER,
                'name' => 'Tier 0: Associate / Member',
                'description' => 'Entry point for emerging professionals, freelancers, sole consultants, solo artisans, individual cooperative members, and enrolled students (0 employees).',
                'employee_band' => '0 employees (Individual / Student / Freelancer)',
                'min_employees' => 0,
                'max_employees' => 0,
                'annual_fee' => 300,
                'has_voting_rights' => true,
                'board_eligible' => true,
                'max_event_delegates' => 1,
                'max_active_opportunities' => 1,
                'max_business_profiles' => 1,
                'directory_placement' => MembershipTier::PLACEMENT_STANDARD,
                'features' => [
                    'self_service_portal',
                    'skills_clinics',
                    'general_networking',
                ],
                'benefits' => [
                    'Membership Certificate & digital business directory listing',
                    'Baseline digital access & self-service portal',
                    'Entry-level skills clinics & micro-credentialing',
                    'Access to general networking sessions & community business forums',
                    '1 individual delegate pass for Chamber events & general meetings',
                    'AGM voting after 2 paid years & Board eligibility after 3 paid years',
                ],
                'sort' => 10,
            ],
            [
                'code' => 'tier-1',
                'class' => MembershipTier::CLASS_CHAMBER,
                'name' => 'Tier 1: Enterprise Basic / MSME',
                'description' => 'Sole proprietors, micro-enterprises, startups, youth-led businesses, and small cooperatives employing 1 to 10 workers.',
                'employee_band' => '1 – 10 employees',
                'min_employees' => 1,
                'max_employees' => 10,
                'annual_fee' => 600,
                'has_voting_rights' => true,
                'board_eligible' => true,
                'max_event_delegates' => 2,
                'max_active_opportunities' => 2,
                'max_business_profiles' => 2,
                'directory_placement' => MembershipTier::PLACEMENT_STANDARD,
                'features' => [
                    'self_service_portal',
                    'skills_clinics',
                    'general_networking',
                    'compliance_clinics',
                    'local_clusters',
                    'msme_expo_subsidy',
                    'bds_baseline',
                    'micro_loan_desk',
                ],
                'benefits' => [
                    'All Tier 0 benefits',
                    'Compliance clinics & tax desk advisory',
                    'Local cluster network access & subsidized MSME EXPO exhibition booths',
                    'Baseline Business Development Services (BDS) & digital readiness toolkits',
                    'Pooled micro-loan eligibility desk',
                    'Up to 2 designated delegates for general meetings, forums & EXPO booths',
                    'Up to 2 active opportunity / job postings',
                ],
                'sort' => 20,
            ],
            [
                'code' => 'tier-2',
                'class' => MembershipTier::CLASS_CHAMBER,
                'name' => 'Tier 2: Enterprise Standard / Professional',
                'description' => 'Established SMEs, commercial operators, licensed professional practices, and medium-sized cooperative societies with 11 to 50 employees.',
                'employee_band' => '11 – 50 employees',
                'min_employees' => 11,
                'max_employees' => 50,
                'annual_fee' => 1200,
                'has_voting_rights' => true,
                'board_eligible' => true,
                'max_event_delegates' => 4,
                'max_active_opportunities' => 5,
                'max_business_profiles' => 3,
                'directory_placement' => MembershipTier::PLACEMENT_FEATURED,
                'features' => [
                    'self_service_portal',
                    'skills_clinics',
                    'general_networking',
                    'compliance_clinics',
                    'local_clusters',
                    'msme_expo_subsidy',
                    'bds_baseline',
                    'micro_loan_desk',
                    'bds_commercial',
                    'b2b_matchmaking',
                    'committee_priority',
                    'climate_tech_grants',
                    'directory_featured',
                ],
                'benefits' => [
                    'All Tier 1 benefits',
                    'Commercial BDS (bankable proposal preparation & trade readiness)',
                    'B2B matchmaking & cross-border supplier links',
                    'Prioritized sub-committee seats & climate-resilience / tech adoption grants',
                    'Featured directory listing with priority placement',
                    'Up to 4 official delegates for Chamber functions, B2B matchmaking & committees',
                    'Up to 5 active opportunity / job postings',
                ],
                'sort' => 30,
            ],
            [
                'code' => 'tier-3',
                'class' => MembershipTier::CLASS_CHAMBER,
                'name' => 'Tier 3: Enterprise Prime / Corporate',
                'description' => 'Large corporations, commercial banks, major hotels, industrial processors, and major cooperative societies and unions with 51+ employees.',
                'employee_band' => '51+ employees',
                'min_employees' => 51,
                'max_employees' => null,
                'annual_fee' => 2700,
                'has_voting_rights' => true,
                'board_eligible' => true,
                'max_event_delegates' => 8,
                'max_active_opportunities' => null,
                'max_business_profiles' => 4,
                'directory_placement' => MembershipTier::PLACEMENT_ANCHOR,
                'features' => [
                    'self_service_portal',
                    'skills_clinics',
                    'general_networking',
                    'compliance_clinics',
                    'local_clusters',
                    'msme_expo_subsidy',
                    'bds_baseline',
                    'micro_loan_desk',
                    'bds_commercial',
                    'b2b_matchmaking',
                    'committee_priority',
                    'climate_tech_grants',
                    'directory_featured',
                    'directory_anchor',
                    'ppd_roundtables',
                    'supplier_diversity',
                    'premier_sponsorships',
                    'vip_concierge',
                ],
                'benefits' => [
                    'All Tier 2 benefits',
                    'Quarterly Ministerial Public-Private Dialogue (PPD) roundtables',
                    'Corporate-MSME supplier diversity & joint-venture matching',
                    'Premier event sponsorship packages (EXPO, AGM Gala, Business Cruise)',
                    'Dedicated account manager & VIP concierging',
                    'Anchor / Premier directory placement & unlimited opportunity postings',
                    'Up to 8 executive delegates including a dedicated reserved gala / PPD table',
                ],
                'sort' => 40,
            ],
            [
                'code' => 'tier-4',
                'class' => MembershipTier::CLASS_ASSOCIATE,
                'name' => 'Tier 4: Institutional Affiliate',
                'description' => 'Sector trade associations, statutory bodies, non-profits, and merchant bodies (e.g., LTA, LILOGA, LIFCS) with objectives aligned to the Chamber.',
                'employee_band' => 'Sector associations, NGOs & statutory bodies',
                'min_employees' => null,
                'max_employees' => null,
                'annual_fee' => 1800,
                'has_voting_rights' => false,
                'board_eligible' => false,
                'max_event_delegates' => 3,
                'max_active_opportunities' => null,
                'max_business_profiles' => 1,
                'directory_placement' => MembershipTier::PLACEMENT_PARTNER,
                'features' => [
                    'self_service_portal',
                    'general_networking',
                    'cluster_cohost',
                    'comanaged_grants',
                    'joint_advocacy',
                    'joint_research',
                ],
                'benefits' => [
                    'Joint sector cluster co-hosting & combined regulatory policy advocacy',
                    'Co-managed grant projects & development partner initiatives',
                    'Shared administrative overheads, ecosystem resource pooling & joint research',
                    'Up to 3 institutional observer delegates for general meetings & advocacy roundtables',
                    'Non-voting observer status; ineligible for elective Board positions',
                ],
                'sort' => 50,
            ],
            [
                'code' => 'honorary',
                'class' => MembershipTier::CLASS_HONORARY,
                'name' => 'Honorary',
                'description' => 'Chamber Members elected at the AGM in recognition of their services to the Chamber. Membership is for life.',
                'employee_band' => null,
                'min_employees' => null,
                'max_employees' => null,
                'annual_fee' => 0,
                'has_voting_rights' => false,
                'board_eligible' => false,
                'max_event_delegates' => 2,
                'max_active_opportunities' => null,
                'max_business_profiles' => 1,
                'directory_placement' => MembershipTier::PLACEMENT_STANDARD,
                'features' => [
                    'self_service_portal',
                    'general_networking',
                ],
                'benefits' => [
                    'Life membership, no annual subscription',
                    'Attend General Meetings',
                    'Does not carry a vote and is not eligible for elective positions',
                ],
                'sort' => 60,
            ],
        ];

        $created = [];
        foreach ($tiers as $tier) {
            $created[$tier['code']] = MembershipTier::firstOrCreate(
                ['code' => $tier['code']],
                $tier + ['is_active' => true],
            );
        }

        // Backfill new entitlement fields on existing Honorary row if it predates this schema.
        if (isset($created['honorary']) && $created['honorary']->max_event_delegates === null) {
            $created['honorary']->update([
                'max_event_delegates' => 2,
                'directory_placement' => MembershipTier::PLACEMENT_STANDARD,
                'features' => ['self_service_portal', 'general_networking'],
            ]);
        }

        // Migrate any legacy Category A–D / associate-affiliate rows to the new Tier 0–4 structure.
        $legacyToNew = [
            'chamber-a' => 'tier-1',
            'chamber-b' => 'tier-2',
            'chamber-c' => 'tier-2',
            'chamber-d' => 'tier-3',
            'associate-affiliate' => 'tier-4',
        ];

        foreach ($legacyToNew as $oldCode => $newCode) {
            $old = MembershipTier::where('code', $oldCode)->first();
            if (! $old || ! isset($created[$newCode])) {
                continue;
            }

            BusinessProfile::withTrashed()
                ->where('membership_tier_id', $old->id)
                ->update([
                    'membership_tier_id' => $created[$newCode]->id,
                    'membership_class' => $created[$newCode]->class,
                    'member_type' => $created[$newCode]->class_label,
                    'member_category' => $created[$newCode]->option_label,
                ]);

            $old->update(['is_active' => false]);
        }

        // Harmonise member_type, member_category, and membership_class on every profile linked to a tier.
        BusinessProfile::withTrashed()
            ->whereNotNull('membership_tier_id')
            ->with('membershipTier')
            ->each(function (BusinessProfile $profile): void {
                $tier = $profile->membershipTier;
                if (! $tier) {
                    return;
                }

                $profile->forceFill([
                    'membership_class' => $tier->class,
                    'member_type' => $tier->class_label,
                    'member_category' => $tier->option_label,
                ]);

                if ($profile->isDirty()) {
                    $profile->saveQuietly();
                }
            });
    }

    private function seedSiteContent(): void
    {
        $content = [
            'about' => [
                'hero' => [
                    'badge' => 'Our Story',
                    'title' => 'About the Chamber',
                    'description' => 'Representing businesses in Livingstone and the surrounding area since 2011, as part of the Zambia Chamber of Commerce and Industry.',
                ],
                'mission' => [
                    'title' => 'Our Mission',
                    'text' => 'To facilitate business through lobbying, advocacy and networking for social and economic development in Livingstone.',
                ],
                'vision' => [
                    'title' => 'Our Vision',
                    'text' => 'To attain a thriving business community and contribute to the Grow Zambia Agenda.',
                ],
                'who_we_are' => [
                    'title' => 'Who We Are',
                    'paragraph_one' => 'The Livingstone Chamber of Commerce and Industry (LivCCI) is an organisation representing businesses in Livingstone under the umbrella of the Zambia Chamber of Commerce and Industry (ZACCI). ZACCI was established in 1933 and registered on 11 October 1990 under the Registrar of Societies Act, with the mandate of advocating for a business environment that promotes business growth.',
                    'paragraph_two' => "LivCCI's mandate is to create an enabling business environment through the promotion and enhancement of a vibrant private sector: through effective interest representation, service delivery, and cooperation between the public and private sectors in building an economy that creates employment and equitable wealth.",
                ],
                'key_initiatives' => [
                    'title' => 'What We Do',
                    'items' => [
                        ['title' => 'Business Support', 'text' => 'Advice, networking opportunities and capacity-building programmes that help businesses, especially SMEs, to thrive.'],
                        ['title' => 'Stakeholder Engagement', 'text' => 'Engagement with government departments and agencies such as the Bank of Zambia, ZRA, the Ministry of Commerce and Industry, the Ministry of Small and Medium Enterprise, ZDA, CEEC and NGOs.'],
                        ['title' => 'Community Engagement', 'text' => 'Community initiatives, including EXPOs and projects that benefit local residents and businesses.'],
                        ['title' => 'Lobby & Advocacy', 'text' => 'Monitoring policy issues that shape the business environment and taking appropriate policy and operational interventions through Public-Private Dialogue.'],
                    ],
                ],
                'headquarters' => [
                    'address' => 'Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone',
                    'postal' => 'PO Box 4037, Livingstone',
                    'email' => 'livcci2019@gmail.com',
                    'phone' => '+260 977 105068 / +260 977 885959',
                ],
            ],
            'strategic-goals' => [
                'hero' => [
                    'badge' => '2027 – 2030',
                    'title' => 'Strategic Plan 2027 – 2030',
                    'description' => 'Transforming LivCCI from a project-dependent operational model into a self-sustaining, growth-oriented Chamber that provides innovative, value-adding business development services through strategic public and private partnerships.',
                ],
                'overall_objective' => [
                    'title' => 'Overall Strategic Objective',
                    'text' => 'Establish a self-sustaining and growth-oriented Chamber that will be able to provide innovative and value-adding business development services through strategic public and private partnerships.',
                ],
                'implementation' => [
                    'title' => 'Implementation',
                    'items' => [
                        '2027 is a transitional year towards a full Budget Support model of funding and operation, while ongoing activities and projects continue.',
                        'Expected outputs and activities are set by Chamber management in an annual work plan for each year.',
                        'Key performance indicators are set for each expected output and outcome to make monitoring straightforward.',
                        'Every annual work plan must contribute to the overall strategic objective and the five intermediate outcome objectives.',
                    ],
                ],
            ],
            'leadership' => [
                'hero' => [
                    'badge' => 'Elected December 2026',
                    'title' => 'Chamber Leadership',
                    'description' => 'The Board manages the business of the Chamber between Council meetings, supported by its sub-committees and the Secretariat.',
                ],
                'governance' => [
                    'title' => 'How the Chamber is Governed',
                    'items' => [
                        ['title' => 'Council', 'text' => 'The entire membership and the Board acting together: the highest decision-making body. It meets at least once a year at the Annual General Meeting.'],
                        ['title' => 'The Board', 'text' => 'The President, two Vice Presidents, the Immediate Past President, the Treasurer, the Council Secretary and four Members at Large. It meets at least six times a year.'],
                        ['title' => 'Trustees', 'text' => 'Three Trustees, nominated by the Board and ratified at the AGM, for a two-year term.'],
                        ['title' => 'Secretariat', 'text' => 'Led by the Administrative Secretary, who runs day-to-day administration, finance and personnel and reports to the Board.'],
                    ],
                ],
                'terms' => [
                    'title' => 'Terms of Office',
                    'items' => [
                        'All elected officers and Members at Large serve a two-year term.',
                        'The President may serve no more than two consecutive two-year terms.',
                        'Candidates must have been fully paid up for the past three years and be in good standing.',
                        'Presidential candidates must have served on the Board for at least two years.',
                        'The Treasurer must hold an appropriate accountancy qualification.',
                    ],
                ],
            ],
            'membership' => [
                'hero' => [
                    'badge' => 'Join the Chamber',
                    'title' => 'Membership',
                    'description' => 'Value-based membership: the benefits, privileges and services you receive correspond to your membership tier.',
                ],
                'classes' => [
                    'title' => 'Classes of Membership',
                    'items' => [
                        ['title' => 'Chamber Members', 'text' => 'Individuals, companies, corporations or organisations engaged in industry, commerce or professional business enterprises.'],
                        ['title' => 'Associate & Affiliate Members', 'text' => 'Trade or professional associations, institutions or bodies whose objectives are wholly or partly similar to those of the Chamber.'],
                        ['title' => 'Honorary Members', 'text' => 'Chamber Members elected at the AGM in recognition of their service to the Chamber. Honorary membership is for life.'],
                    ],
                ],
                'rules' => [
                    'title' => 'Subscriptions & Good Standing',
                    'items' => [
                        ['title' => 'Due date', 'text' => 'Annual subscriptions are fixed at the AGM and are payable by 1 January each year. The financial year runs from 1 January to 31 December.'],
                        ['title' => 'Good standing', 'text' => 'A member in good standing has fully paid the current annual subscription, has up-to-date details in the register, and is not under any suspension or disciplinary action.'],
                        ['title' => 'Voting', 'text' => 'Members who have not paid within 30 days of the due date lose the right to vote. To vote at the AGM a member must be in good standing and fully paid up for at least two years.'],
                        ['title' => 'Suspension', 'text' => 'A subscription still unpaid on 31 March leads to suspension. The member is notified and given one further month to pay before membership terminates.'],
                        ['title' => 'Reinstatement', 'text' => 'A terminated member may apply for reinstatement within 90 days by paying all outstanding subscriptions and the reinstatement fee.'],
                        ['title' => 'Payment plans', 'text' => 'In exceptional circumstances the Board may allow subscriptions to be paid over up to 12 months, during which membership is not suspended.'],
                        ['title' => 'Resignation', 'text' => 'Resignations must be made in writing before 31 December, otherwise the next year\'s subscription is payable.'],
                    ],
                ],
            ],
        ];

        foreach ($content as $page => $sections) {
            foreach ($sections as $section => $value) {
                SiteContent::updateOrCreate(['page' => $page, 'section' => $section], ['content' => $value]);
            }
        }
    }

    private function seedPillars(): void
    {
        $pillars = StrategicPlanDefaults::pillars();

        foreach ($pillars as $pillar) {
            StrategicPillar::firstOrCreate(['slug' => $pillar['slug']], $pillar);
        }
    }

    private function seedBoard(): void
    {
        if (BoardMember::exists()) {
            return;
        }

        $termStart = '2026-12-01';
        $termEnd = '2028-11-30';

        $board = [
            ['name' => 'Anthony Ranjan', 'position' => 'president', 'gender' => 'male', 'photo_url' => '/images/leader/Ranjan.webp'],
            ['name' => 'Banwell Mwila', 'position' => 'immediate_past_president', 'gender' => 'male', 'photo_url' => '/images/leader/Banwell.webp'],
            ['name' => 'Dickson Mwika', 'position' => 'vice_president_admin', 'gender' => 'male', 'photo_url' => '/images/leader/Dickson.webp'],
            ['name' => 'Ruth Hensen', 'position' => 'vice_president_commerce', 'gender' => 'female', 'photo_url' => '/images/leader/Ruth.webp'],
            ['name' => 'Jehoram Mwila', 'position' => 'council_secretary', 'gender' => 'male'],
            ['name' => 'Mutale Kabamba', 'position' => 'treasurer', 'gender' => 'male', 'photo_url' => '/images/leader/Kabamba.webp'],
            ['name' => 'Alex Muketoi', 'position' => 'member_at_large', 'gender' => 'male', 'photo_url' => '/images/leader/Alex.webp'],
            ['name' => 'Sydney Sinkamba', 'position' => 'member_at_large', 'gender' => 'male'],
            ['name' => 'Fred Mubita', 'position' => 'member_at_large', 'gender' => 'male'],
            ['name' => 'Peter Katebe', 'position' => 'member_at_large', 'gender' => 'male'],
        ];

        foreach ($board as $i => $member) {
            BoardMember::create($member + [
                'term_start' => $termStart,
                'term_end' => $termEnd,
                'sort' => $i,
                'is_active' => true,
            ]);
        }
    }

    /** The President's welcome becomes the first slide of the home page statements. */
    private function seedStatements(): void
    {
        if (Statement::exists()) {
            return;
        }

        $president = BoardMember::active()->where('position', 'president')->first();

        Statement::create([
            'kind' => Statement::KIND_LEADER,
            'board_member_id' => $president?->id,
            'name' => $president?->name ?? 'The President',
            'role' => 'President – LivCCI',
            'heading' => 'Welcome from the President',
            'greeting' => 'Dear Members and Partners,',
            'message' => "It is with great pleasure that I welcome you to the Livingstone Chamber of Commerce and Industry. As the economic heartbeat of southern Zambia, our organization serves as a vital bridge between government, business, and communities.\n\nTogether, we champion policy reforms, facilitate trade missions, and empower entrepreneurs to achieve their dreams. Whether you're a startup, SME, or established corporation, we're here to support your growth journey.",
            'photo_path' => $president?->photo_url ?? '/images/leader/Ranjan.webp',
            'sort' => 0,
            'is_active' => true,
        ]);
    }

    private function seedCommittees(): void
    {
        $committees = [
            'Finance Committee' => 'Oversees budgets, financial policy, books of account and the Chamber\'s financial sustainability targets.',
            'Membership Committee' => 'Drives recruitment and retention, investigates subscription arrears after 31 March and makes recommendations to the Board.',
            'Health and Environment Committee' => 'Promotes green initiatives: waste management, energy efficiency and environmental conservation.',
            'Tourism Committee' => 'Represents the tourism sector and promotes sustainable, eco-friendly tourism practices.',
            'IT and Marketing Committee' => 'Leads Chamber branding, the website, social media and member communication.',
            'Research Committee' => 'Builds evidence-based policy and business research to support lobby and advocacy.',
            'Agriculture Committee' => 'Represents agricultural businesses and cooperatives and promotes agri-value chains.',
            'Trade and Services Committee' => 'Represents trade, retail, wholesale and services businesses, including cross-border trade.',
        ];

        $sort = 10;
        foreach ($committees as $name => $tor) {
            Committee::firstOrCreate(['name' => $name], [
                'terms_of_reference' => $tor,
                'sort' => $sort,
                'is_active' => true,
            ]);
            $sort += 10;
        }
    }

    private function seedGovernanceDocuments(): void
    {
        $documents = [
            'portal-documents/livcci-constitution-2026.pdf' => [
                'title' => 'LivCCI Constitution (2026)',
                'description' => 'Final draft by the Constitution Review Committee: membership, governance, meetings and finances of the Chamber.',
            ],
            'portal-documents/livcci-strategic-plan-2027-2030.pdf' => [
                'title' => 'LivCCI Strategic Plan 2027 – 2030',
                'description' => 'The four strategic pillars, situational analysis and implementation plan for 2027 – 2030.',
            ],
        ];

        foreach ($documents as $path => $meta) {
            if (! Storage::disk('public')->exists($path)) {
                continue;
            }

            PortalDocument::firstOrCreate(['file_path' => $path], $meta + [
                'scope' => 'chamber',
                'category' => 'Policy',
                'document_date' => now()->toDateString(),
                'is_public' => true,
            ]);
        }
    }

    /**
     * Link existing business profiles to tiers and open their current-year subscription.
     */
    private function linkExistingMembers(): void
    {
        $year = (int) now()->year;

        BusinessProfile::withTrashed()->whereNull('membership_tier_id')->each(function (BusinessProfile $profile) {
            $tier = MembershipTier::resolve($profile->member_category)
                ?? MembershipTier::resolve($profile->membership_type)
                ?? MembershipTier::where('code', 'tier-1')->first()
                ?? MembershipTier::active()->where('class', MembershipTier::CLASS_CHAMBER)->first();

            $profile->forceFill([
                'membership_tier_id' => $tier?->id,
                'membership_class' => $tier?->class ?? MembershipTier::CLASS_CHAMBER,
            ])->saveQuietly();
        });

        BusinessProfile::query()->each(function (BusinessProfile $profile) use ($year) {
            if ($profile->subscriptions()->exists()) {
                return;
            }

            $due = (float) ($profile->annual_fee ?: $profile->membershipTier?->annual_fee ?: 0);
            $paid = min((float) $profile->total_paid, $due);

            MembershipSubscription::create([
                'business_profile_id' => $profile->id,
                'year' => $year,
                'amount_due' => $due,
                'amount_paid' => $paid,
                'paid_in_full_at' => $due > 0 && $paid >= $due ? ($profile->last_payment_date ?? now()) : null,
                'invoice_id' => $profile->invoices()->oldest('id')->value('id'),
            ]);

            $standing = match (true) {
                $profile->status === 'pending' && (float) $profile->total_paid <= 0 => BusinessProfile::STANDING_PENDING,
                $due > 0 && $paid >= $due => BusinessProfile::STANDING_GOOD,
                (float) $profile->total_paid > 0 => BusinessProfile::STANDING_VOTING_SUSPENDED,
                default => BusinessProfile::STANDING_PENDING,
            };

            $profile->forceFill([
                'standing' => $standing,
                'subscription_expiry' => $standing === BusinessProfile::STANDING_GOOD
                    ? now()->endOfYear()->toDateString()
                    : $profile->subscription_expiry,
            ])->saveQuietly();
        });
    }
}
