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
        $chamberBenefits = [
            'Certificate of Membership and listing in the member register (7.4)',
            'Listing in the online Member Directory',
            'Annual Reports and Chamber publications free or at a reduced rate (7.6.1)',
            'Bring any matter before the Board, with a response within 14 days (7.6.2)',
            'Attend and take part in all General Meetings (14.3)',
            'Vote at the AGM after two years fully paid up in good standing (9.1)',
            'Eligible for election to the Board after three years fully paid up (10.1.4)',
            'Access to business development services, networking and Chamber events',
        ];

        $tiers = [
            ['code' => 'chamber-a', 'class' => MembershipTier::CLASS_CHAMBER, 'name' => 'Category A', 'employee_band' => 'Up to 10 employees', 'min_employees' => 0, 'max_employees' => 10, 'annual_fee' => 1800, 'sort' => 10],
            ['code' => 'chamber-b', 'class' => MembershipTier::CLASS_CHAMBER, 'name' => 'Category B', 'employee_band' => '11 – 30 employees', 'min_employees' => 11, 'max_employees' => 30, 'annual_fee' => 3000, 'sort' => 20],
            ['code' => 'chamber-c', 'class' => MembershipTier::CLASS_CHAMBER, 'name' => 'Category C', 'employee_band' => '31 – 50 employees', 'min_employees' => 31, 'max_employees' => 50, 'annual_fee' => 3600, 'sort' => 30],
            ['code' => 'chamber-d', 'class' => MembershipTier::CLASS_CHAMBER, 'name' => 'Category D', 'employee_band' => 'Above 50 employees', 'min_employees' => 51, 'max_employees' => null, 'annual_fee' => 6000, 'sort' => 40],
        ];

        foreach ($tiers as $tier) {
            MembershipTier::firstOrCreate(['code' => $tier['code']], $tier + [
                'description' => 'Individuals, companies, corporations or organisations engaged in industry, commerce or professional business (Constitution 7.1.1).',
                'benefits' => $chamberBenefits,
                'has_voting_rights' => true,
                'board_eligible' => true,
            ]);
        }

        MembershipTier::firstOrCreate(['code' => 'associate-affiliate'], [
            'class' => MembershipTier::CLASS_ASSOCIATE,
            'name' => 'Associate & Affiliate',
            'description' => 'Trade or professional associations, institutions or bodies with objectives wholly or partly similar to those of the Chamber (Constitution 7.1.2).',
            'annual_fee' => 1800,
            'benefits' => [
                'Receive notices of and attend General Meetings (6.2)',
                'Annual Reports and Chamber publications',
                'Partnership and networking platforms for member businesses',
                'Not eligible for elective positions and does not vote (10.1.4(d))',
            ],
            'has_voting_rights' => false,
            'board_eligible' => false,
            'sort' => 50,
        ]);

        MembershipTier::firstOrCreate(['code' => 'honorary'], [
            'class' => MembershipTier::CLASS_HONORARY,
            'name' => 'Honorary',
            'description' => 'Chamber Members elected at the AGM in recognition of their services to the Chamber. Membership is for life (Constitution 7.1.3).',
            'annual_fee' => 0,
            'benefits' => [
                'Life membership, no annual subscription',
                'Attend General Meetings',
                'Does not carry a vote (9.1.2) and is not eligible for elective positions (10.1.4(d))',
            ],
            'has_voting_rights' => false,
            'board_eligible' => false,
            'sort' => 60,
        ]);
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
                    'email' => 'livcci@yahoo.com',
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
                    'badge' => 'Elected November 2024',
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
                        'All elected officers and Members at Large serve a two-year term (8.2).',
                        'The President may serve no more than two consecutive two-year terms (8.3.1).',
                        'Candidates must have been fully paid up for the past three years and be in good standing (10.1.4).',
                        'Presidential candidates must have served on the Board for at least two years (8.2).',
                        'The Treasurer must hold an appropriate accountancy qualification (8.3.3).',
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

        $termStart = '2024-11-01';
        $termEnd = '2026-11-30';

        $board = [
            ['name' => 'Banwell Mwila', 'position' => 'president', 'gender' => 'male'],
            ['name' => 'Anthony Ranjan', 'position' => 'vice_president_admin', 'gender' => 'male'],
            ['name' => 'Peggy M. Hamukoma', 'position' => 'vice_president_commerce', 'gender' => 'female'],
            ['name' => 'Kennedy Chaile', 'position' => 'treasurer', 'gender' => 'male'],
            ['name' => 'Peter Katebe', 'position' => 'council_secretary', 'gender' => 'male'],
            ['name' => 'Steven Mwiinga', 'position' => 'member_at_large', 'portfolio' => 'Vice Secretary', 'gender' => 'male'],
            ['name' => 'Petronella Mbesha', 'position' => 'member_at_large', 'portfolio' => 'Marketing', 'gender' => 'female'],
            ['name' => 'Isaac Kapya', 'position' => 'member_at_large', 'portfolio' => 'Membership', 'gender' => 'male'],
            ['name' => 'Diana Chipasha', 'position' => 'member_at_large', 'portfolio' => 'Research', 'gender' => 'female'],
            ['name' => 'Nyambe Mwangala', 'position' => 'trustee', 'gender' => 'male'],
            ['name' => 'Dickson Mwika', 'position' => 'trustee', 'gender' => 'male'],
            ['name' => 'Ruth Hansen', 'position' => 'trustee', 'gender' => 'female'],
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
            'photo_path' => '/images/leader/man2.png',
            'sort' => 0,
            'is_active' => true,
        ]);
    }

    private function seedCommittees(): void
    {
        $committees = [
            'Finance Committee' => 'Oversees budgets, financial policy, books of account and the Chamber\'s financial sustainability targets.',
            'Membership Committee' => 'Drives recruitment and retention, investigates subscription arrears after 31 March and makes recommendations to the Board (7.7.2).',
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
                ?? MembershipTier::where('code', 'chamber-a')->first();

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
