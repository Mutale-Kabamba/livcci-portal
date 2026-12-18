<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\EventOrder;
use App\Models\EventTicketType;
use App\Models\User;
use App\Services\Events\EventCheckoutService;
use App\Services\Events\EventPaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Thinker\JobModule\Models\JobListing;

/**
 * The 2027 calendar (7 workshops, 4 Chamber events, 1 partner event) and open opportunities
 * (Chamber tenders, consultancy, internship, training and grant calls, plus member job posts).
 * Additive and safe to run again: rows are found by slug / title, never duplicated.
 *
 *   php artisan db:seed --class=UpcomingActivitiesSeeder
 */
class UpcomingActivitiesSeeder extends Seeder
{
    public function run(): void
    {
        config(['mail.default' => 'array']);
        $this->events();
        $this->opportunities();
    }

    // ── 2027 calendar ────────────────────────────────────────────

    private function events(): void
    {
        $workshop = fn (string $date, string $title, string $venue, int $member, int $guest, string $about, ?string $opens = null) => [
            'title' => $title, 'type' => 'Workshop', 'date' => $date, 'start' => '09:00', 'end' => '13:00', 'venue' => $venue,
            'capacity' => 40, 'types' => [['Member', $member, true], ['Non-member', $guest, false]], 'opens' => $opens,
            'description' => "{$about}\n\nA half-day practical workshop with tea break and certificate of attendance. Members pay the member rate for up to two staff.",
        ];

        $calendar = [
            [
                'title' => 'New Year Business Breakfast & 2027 Economic Outlook', 'type' => 'Networking', 'date' => '2027-01-21',
                'start' => '07:00', 'end' => '09:30', 'venue' => 'Zambezi Riverside Hotel & Spa, Livingstone', 'capacity' => 90,
                'types' => [['Member', 150, true], ['Non-member', 250, false]], 'opens' => null, 'bookings' => 14,
                'description' => "Start the year with the Livingstone business community. A panel of bankers, ZRA and tourism leaders on what the 2027 national budget means for local businesses, followed by networking over breakfast.",
            ],
            $workshop('2027-02-17', 'ZRA Smart Invoice & Tax Changes 2027', 'Falls Lodge & Conference Centre, Livingstone', 150, 250,
                'What changes in the 2027 tax year: Smart Invoice, turnover tax thresholds and filing deadlines, with a ZRA tax desk on hand for your questions.') + ['bookings' => 6],
            [
                'title' => 'Annual General Meeting 2027', 'type' => 'Conference', 'date' => '2027-03-27', 'start' => '08:30', 'end' => '13:00',
                'venue' => 'Falls Lodge & Conference Centre, Livingstone', 'capacity' => 120, 'opens' => '2027-02-01',
                'types' => [['Member delegate', 0, true], ['Guest', 200, false]],
                'description' => "The Chamber's AGM: President's report, audited FY 2026 accounts, the Treasurer's report, adoption of the 2027 budget and election of Member-at-Large seats. Only members in good standing may vote. Business breakfast to follow.",
            ],
            $workshop('2027-03-24', 'Selling Livingstone: Tourism Marketing for the Peak Season', 'Zambezi Riverside Hotel & Spa, Livingstone', 150, 300,
                'Online travel agents, social media and packaging with other operators to fill rooms and tours from June to October.', '2027-01-25'),
            [
                'title' => 'Peak Season Tourism Indaba 2027', 'type' => 'Conference', 'date' => '2027-04-15', 'start' => '09:00', 'end' => '16:00',
                'venue' => 'Livingstone Museum grounds', 'kind' => ChamberEvent::KIND_PARTNER, 'partner_name' => 'Livingstone Tourism Operators Association',
                'partner_registration_url' => 'https://example.com/tourism-indaba-2027',
                'description' => 'Hosted by the Livingstone Tourism Operators Association, a Chamber member. Operators, lodges and the Zambia Tourism Agency plan for the 2027 peak season. Register with the organisers.',
            ],
            $workshop('2027-05-19', 'Meet the Lenders: Access to Finance Clinic', 'Falls Lodge & Conference Centre, Livingstone', 100, 250,
                'Banks, microfinance and the Citizens Economic Empowerment Commission explain their 2027 products, then meet MSMEs one-to-one about loan applications.', '2027-03-15'),
            $workshop('2027-06-23', 'Fire Safety & First Aid at Work', 'Falls Lodge & Conference Centre, Livingstone', 150, 250,
                'Fire marshal and first aid training for staff, with practical drills. Meets the training requirement for many workplace inspections.', '2027-04-20'),
            [
                'title' => 'Livingstone MSME EXPO 2027', 'type' => 'Expo', 'date' => '2027-07-22', 'end_date' => '2027-07-24', 'start' => '09:00', 'end' => '17:00',
                'venue' => 'Livingstone Showgrounds', 'capacity' => 2000, 'opens' => '2027-05-03',
                'types' => [['Day visitor', 50, false], ['3-day pass', 100, false]],
                'description' => "Three days of exhibitors, buyers and business clinics for Southern Province MSMEs. Exhibition booths: ZMW 750 for members, ZMW 1,200 for others (book through the Secretariat). Sponsorship packages are available.",
            ],
            $workshop('2027-08-18', 'Digital Payments & E-commerce for MSMEs', 'Zambezi Riverside Hotel & Spa, Livingstone', 150, 300,
                'Taking mobile money and card payments, selling online and keeping digital records, with live demos from payment providers.', '2027-06-14'),
            $workshop('2027-09-22', 'Pitch for Investment: Women & Youth in Business', 'Falls Lodge & Conference Centre, Livingstone', 100, 200,
                'Build and practise a five-minute investor pitch. The best three pitches win a slot at the MSME Investment Forum. Co-hosted with the Livingstone Women in Business Network and Zambezi Youth Enterprise Trust.', '2027-07-19'),
            [
                'title' => 'Zambezi Business Cruise 2027', 'type' => 'Networking', 'date' => '2027-10-29', 'start' => '17:00', 'end' => '20:30',
                'venue' => 'Zambezi River (boarding at the Zambezi Sunset Cruises jetty)', 'capacity' => 80, 'opens' => '2027-08-30',
                'types' => [['Member', 450, true], ['Non-member', 600, false]],
                'description' => 'The Chamber\'s sunset networking cruise on the Zambezi: dinner, live music and an evening with members and partners.',
            ],
            $workshop('2027-11-10', 'Year-end Tax Planning & Financial Statements', 'Falls Lodge & Conference Centre, Livingstone', 150, 250,
                'Closing your books for the year, provisional tax and preparing simple financial statements your bank will accept.', '2027-09-27'),
        ];

        foreach ($calendar as $e) {
            $this->event($e);
        }
        $this->command?->info(count($calendar) . ' events in the 2027 calendar.');
    }

    private function event(array $e): void
    {
        $slug = Str::slug($e['title']);
        if (ChamberEvent::where('slug', $slug)->exists()) {
            return;
        }

        $kind = $e['kind'] ?? ChamberEvent::KIND_CHAMBER;
        $starts = Carbon::parse("{$e['date']} {$e['start']}", ChamberEvent::TZ);
        $ends = Carbon::parse(($e['end_date'] ?? $e['date']) . " {$e['end']}", ChamberEvent::TZ);
        $chamber = $kind === ChamberEvent::KIND_CHAMBER;

        $event = ChamberEvent::create([
            'title' => $e['title'], 'slug' => $slug, 'type' => $e['type'], 'kind' => $kind,
            'event_date' => $e['date'], 'event_end_date' => $e['end_date'] ?? null, 'starts_at' => $starts, 'ends_at' => $ends,
            'venue' => $e['venue'], 'description' => $e['description'], 'audience' => ChamberEvent::AUDIENCE_PUBLIC,
            'rsvp_status' => $chamber ? ChamberEvent::RSVP_OPEN : ChamberEvent::RSVP_DRAFT,
            'rsvp_opens_at' => $chamber ? Carbon::parse($e['opens'] ?? now()) : null,
            'rsvp_closes_at' => $chamber ? $starts->copy()->subHours(2) : null,
            'capacity' => $e['capacity'] ?? null, 'waitlist_enabled' => false, 'require_good_standing' => false, 'print_fee' => 5,
            'partner_name' => $e['partner_name'] ?? null, 'partner_registration_url' => $e['partner_registration_url'] ?? null,
        ]);

        foreach ($e['types'] ?? [] as $i => [$name, $price, $membersOnly]) {
            $event->ticketTypes()->create(['name' => $name, 'price' => $price, 'sort' => $i,
                'audience_restriction' => $membersOnly ? EventTicketType::RESTRICT_MEMBERS : null]);
        }

        if (($e['bookings'] ?? 0) > 0) {
            $this->earlyBookings($event, $e['bookings']);
        }
    }

    /** Members who have already booked (and mostly paid) for events whose registration is open. */
    private function earlyBookings(ChamberEvent $event, int $count): void
    {
        $staff = User::where('role', 'secretariat')->first() ?? User::where('is_admin', true)->first();
        $type = $event->ticketTypes()->where('audience_restriction', EventTicketType::RESTRICT_MEMBERS)->first();
        $members = BusinessProfile::where('is_active', true)->where('standing', BusinessProfile::STANDING_GOOD)
            ->with('user')->inRandomOrder()->limit($count)->get();

        foreach ($members as $i => $business) {
            try {
                $user = $business->user;
                $attendees = [['name' => $user->name, 'email' => $user->email]];
                if ($i % 3 === 0 && ($business->eventDelegateLimit($event) ?? 2) > 1) {
                    $attendees[] = ['name' => 'Colleague of ' . $user->name];
                }
                $order = app(EventCheckoutService::class)->start($event, ['name' => $user->name, 'email' => $user->email],
                    [['ticket_type_id' => $type->id, 'attendees' => $attendees]], $user, $business, EventOrder::METHOD_BANK);
                if ($i % 4 !== 3 && $staff) { // a few still to pay
                    app(EventPaymentService::class)->recordOfficePayment($order, EventOrder::METHOD_BANK, $staff, 'DEP' . (40000 + $order->id));
                }
            } catch (\Throwable $e) {
                $this->command?->warn("  booking skipped: {$e->getMessage()}");
            }
        }
    }

    // ── Opportunities ────────────────────────────────────────────

    private function opportunities(): void
    {
        $chamber = User::where('role', 'secretariat')->first() ?? User::where('is_admin', true)->firstOrFail();
        $approver = User::where('role', 'super_admin')->first() ?? $chamber;
        $livcci = 'Livingstone Chamber of Commerce & Industry';
        $cv = [['label' => 'CV', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true]];
        $bid = [['label' => 'Technical & financial proposal', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 10, 'required' => true],
            ['label' => 'PACRA certificate & ZRA tax clearance', 'accepted_types' => 'any_archive', 'max_size_mb' => 10, 'required' => true]];

        $listings = [
            // Posted by the Chamber
            [null, 'tender', 'Tender: Event Management Services for MSME EXPO 2027', $livcci, '2027-02-26',
                'Supply and set-up of tents, stage, sound, power and cleaning for the three-day MSME EXPO (22–24 July 2027).',
                '<p>The Chamber invites proposals from registered event service providers for the Livingstone MSME EXPO 2027 at the Livingstone Showgrounds.</p><p><strong>Scope</strong></p><ul><li>Exhibitor tents and stage for 40 exhibitors</li><li>PA system and standby generator</li><li>Daily cleaning and waste removal</li></ul><p>Preference will be given to Chamber members in good standing.</p>', $bid, null],
            [null, 'consultancy', 'Consultancy: Livingstone MSME Baseline Survey 2027', $livcci, '2027-01-29',
                'Design and run a survey of 300 MSMEs in Livingstone and produce a baseline report for the MSME Digital & Finance Readiness Programme.',
                '<p>Funded by the Southern Province MSME Development Fund. The consultant will design the questionnaire, train enumerators, collect data from 300 businesses and present a baseline report by 30 April 2027.</p><p><strong>Requirements</strong></p><ul><li>Degree in economics, statistics or a related field</li><li>Proven experience in business or household surveys</li></ul>', $bid, 'Lump sum, ZMW 18,000 – 22,000'],
            [null, 'training', 'Digital & Finance Readiness Coaching: Cohort 2 (20 MSMEs)', $livcci, '2027-01-22',
                'Free one-to-one business coaching for 20 member MSMEs, February to June 2027.',
                '<p>Cohort 2 of the grant-funded coaching programme. Each business gets six coaching sessions on bookkeeping, digital payments and preparing a loan application.</p><p>Open to Tier 0–2 members in good standing.</p>', [], 'Free for members'],
            [null, 'internship', 'Membership & Communications Intern (6 months)', $livcci, '2027-01-15',
                'Support member services, the directory and the Chamber\'s social media from February 2027.',
                '<p>A six-month paid internship at the Chamber secretariat for a recent graduate in business, marketing or communications.</p><ul><li>Update the member directory and follow up renewals</li><li>Write posts and newsletters</li><li>Help run workshops and the AGM</li></ul>', $cv, 'Monthly allowance ZMW 2,000'],
            [null, 'grant', 'Southern Province MSME Development Fund: 2027 Call for Proposals', 'Southern Province MSME Development Fund', '2027-03-15',
                'Grants of ZMW 15,000 – 50,000 for MSMEs and cooperatives expanding production or adopting new technology.',
                '<p>The Fund invites proposals from registered MSMEs and cooperatives in Southern Province. The Chamber offers members free help to prepare their applications at its business development desk.</p>', $bid, 'ZMW 15,000 – 50,000'],

            // Posted by members
            ['Zambezi Riverside Hotel & Spa', 'job', 'Executive Chef', null, '2027-01-31',
                'Lead a kitchen team of 14 at a riverside hotel and spa.',
                '<p>We are looking for an Executive Chef to lead our restaurant and banqueting kitchens.</p><ul><li>Diploma in culinary arts</li><li>5 years\' experience, 2 as head chef</li><li>Menu costing and food safety (HACCP)</li></ul>', $cv, 'Competitive, with accommodation'],
            ['Riverside Safaris & Tours', 'job', 'Safari & Activity Guides (Seasonal 2027)', null, '2027-03-31',
                'Guide game drives, walking safaris and river activities, May to November 2027.',
                '<p>Licensed guides wanted for the 2027 season.</p><ul><li>Valid ZTA guide licence</li><li>First aid certificate</li><li>Second language an advantage</li></ul>', $cv, 'Daily rate plus tips'],
            ['Southern Grain Millers Ltd', 'job', 'Maintenance Technician (Mill)', null, '2027-01-20',
                'Keep the milling and packaging lines running: preventive maintenance and breakdown repairs.',
                '<p>Craft certificate or diploma in mechanical or electrical engineering, with 3 years\' experience in a factory.</p>', $cv, null],
            ['Victoria Falls Microfinance Ltd', 'job', 'Loan Officers (3 posts)', null, '2027-01-25',
                'Grow and manage a portfolio of MSME loans in Livingstone, Kazungula and Zimba.',
                '<p>Diploma or degree in finance, accounting or business. Motorbike licence required. Experience in microfinance is an advantage.</p>', $cv, 'Basic salary plus portfolio bonus'],
            ['Zambezi IT Solutions', 'graduate_program', 'Graduate Software Developer Programme 2027', null, '2027-02-12',
                'A 12-month paid programme for two ICT graduates: web and mobile development on real client projects.',
                '<p>For 2025 or 2026 graduates in computer science or ICT. You will be mentored by senior developers and rotate through web, mobile and support work.</p>', $cv, 'Monthly stipend'],
            ['Zambezi IT Solutions', 'job', 'Network & IT Support Technician', null, '2027-01-18',
                'Install and support networks, CCTV and computers for lodges and businesses.',
                '<p>Diploma in ICT with networking experience. A valid driving licence is required.</p>', $cv, null],
            ['Musi Construction & Civil Works', 'tender', 'Tender: Supply of Crushed Stone & River Sand (2027)', null, '2027-02-05',
                'Supply of aggregates for road and building works in Livingstone during 2027.',
                '<p>Suppliers are invited to quote for crushed stone (various sizes) and river sand, delivered to sites in Livingstone, under a one-year framework contract.</p>', $bid, null],
            ['Kabompo Street Bakery', 'job', 'Bakery Shift Supervisor', null, '2027-01-14',
                'Run the early production shift: staff, quality and hygiene.',
                '<p>Two years\' experience in a bakery or food factory and a food handler\'s certificate.</p>', $cv, null],
            ['Mukuni Wholesale & Distribution', 'job', 'Delivery Driver (Class C)', null, '2027-01-12',
                'Deliver orders to retailers across Livingstone and Kazungula.',
                '<p>Valid Class C licence, clean driving record and knowledge of Southern Province routes.</p>', $cv, null],
            ['Livingstone Women in Business Network', 'fellowship', 'Women in Business Mentorship Fellowship 2027', null, '2027-02-20',
                'Nine months of mentoring by established business women, for 15 women-owned MSMEs.',
                '<p>Fellows meet their mentor monthly, join peer circles and pitch at the Chamber\'s September investment workshop.</p>', [], 'Free'],
            ['Zambezi Youth Enterprise Trust', 'scholarship', 'Youth Enterprise Bursary 2027', null, '2027-02-28',
                'Bursaries for 10 young people (18–30) to complete a certificate in business or a trade.',
                '<p>Covers tuition at a recognised college in Livingstone. Applicants must be residents of Livingstone with a business idea or a small business.</p>', $cv, 'Full tuition'],
        ];

        $made = 0;
        foreach ($listings as [$company, $type, $title, $organisation, $deadline, $summary, $description, $documents, $pay]) {
            if (JobListing::withTrashed()->where('title', $title)->exists()) {
                continue;
            }
            $business = $company ? BusinessProfile::where('company_name', $company)->first() : null;
            $owner = $business?->user ?? $chamber;

            $listing = new JobListing([
                'title' => $title, 'summary' => $summary, 'description' => $description, 'opportunity_type' => $type,
                'organization' => $organisation ?? $company, 'work_mode' => 'on_site', 'location' => 'Livingstone',
                'compensation' => $pay, 'deadline' => $deadline, 'application_mode' => 'platform_form',
                'form_fields' => [['label' => 'Phone number', 'type' => 'text', 'required' => true]],
                'document_requests' => $documents,
            ]);
            $listing->owner()->associate($owner);
            $listing->submitted_at = now()->subDays(3 + $made % 10);
            $listing->status = 'published';
            $listing->approved_at = now()->subDays(1 + $made % 8);
            $listing->approved_by = $approver->id;
            $listing->save();
            $made++;
        }
        $this->command?->info("{$made} opportunities published.");
    }
}
