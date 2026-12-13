<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\ChamberEvent;
use App\Models\MembershipTier;
use App\Models\Statement;
use App\Models\User;
use Thinker\JobModule\Models\JobListing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Starter content for a live site. Safe in production: no Faker, and safe to run again
 * (it finds existing rows by email / name / title instead of duplicating them).
 *
 *   php artisan db:seed --class=LiveDemoSeeder --force
 *
 * Admin login: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD in the environment first.
 * If no password is set, a random one is generated and printed once.
 */
class LiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->seedAdmin();
        $businesses = $this->seedBusinesses();
        $this->seedEvents();
        $this->seedJob($admin, $businesses['Tourism & Hospitality'] ?? null);
        $this->seedMemberStatement($businesses['Tourism & Hospitality'] ?? null);
    }

    private function seedAdmin(): User
    {
        $email = env('SEED_ADMIN_EMAIL', 'admin@livcci.org');

        if ($existing = User::where('email', $email)->first()) {
            $this->command?->info("Admin {$email} already exists, left unchanged.");

            return $existing;
        }

        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(16, symbols: false);

        $admin = User::create([
            'name' => 'LivCCI Administrator',
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
            'role' => 'super_admin',
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->command?->warn("Admin created: {$email}");
        if (! env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn("Password: {$password}  (shown once: sign in and change it)");
        }

        return $admin;
    }

    /** @return array<string, BusinessProfile> keyed by sector */
    private function seedBusinesses(): array
    {
        $owner = User::firstOrCreate(
            ['email' => 'sample.member@livcci.org'],
            ['name' => 'Sample Member', 'password' => Hash::make(Str::random(40)), 'role' => 'member'],
        );

        $tier = MembershipTier::where('code', 'chamber-a')->first();

        $samples = [
            'Tourism & Hospitality' => ['Victoria Falls River Lodge', 'Lodges & Hotels', 'Riverside lodge offering accommodation, sunset cruises and guided tours of the Victoria Falls.', 'Mosi-oa-Tunya Road, Livingstone'],
            'Trade & Commerce' => ['Zambezi Trading Ltd', 'Wholesalers', 'Wholesale supplier of groceries and household goods to retailers across Southern Province.', 'Akapelwa Street, Livingstone'],
            'Financial Services' => ['Mosi Microfinance', 'Microfinance', 'Small business loans and savings products for traders and MSMEs in Livingstone.', 'Mutelo Street, Livingstone'],
            'Construction & Engineering' => ['Maramba Builders & Engineering', 'General Contractors', 'Building contractor for commercial, residential and road works.', 'Industrial Area, Livingstone'],
            'Agriculture & Manufacturing' => ['Southern Grain Millers', 'Food Processing', 'Maize milling and packaging of breakfast and roller meal for the local market.', 'Dambwa North, Livingstone'],
            'IT & Creative Media' => ['Falls Digital Studio', 'Web & Software Development', 'Websites, branding and digital marketing for tourism and local businesses.', 'Kabompo Road, Livingstone'],
            'Cooperatives & Social Enterprise' => ['Mukuni Crafts Cooperative', 'Craft Cooperatives', 'Women-led cooperative producing and selling handmade crafts and curios.', 'Mukuni Village, Livingstone'],
        ];

        $sectors = array_keys(config('industries.sectors', []));
        $profiles = [];

        foreach ($samples as $sector => [$name, $activity, $about, $address]) {
            if (! in_array($sector, $sectors, true)) {
                continue;
            }

            $activities = in_array($activity, config("industries.sectors.{$sector}", []), true)
                ? [$activity]
                : array_slice(config("industries.sectors.{$sector}", []), 0, 1);

            $profiles[$sector] = BusinessProfile::firstOrCreate(['company_name' => $name], [
                'user_id' => $owner->id,
                'industry_sector' => $sector,
                'business_activities' => $activities,
                'member_type' => 'Business',
                'member_category' => 'chamber-a',
                'membership_tier_id' => $tier?->id,
                'membership_class' => $tier?->class ?? MembershipTier::CLASS_CHAMBER,
                'membership_type' => 'Ordinary',
                'tpin' => '10000000' . str_pad((string) (count($profiles) + 1), 2, '0', STR_PAD_LEFT),
                'short_description' => $about,
                'contact_email' => 'info@' . Str::slug($name) . '.example',
                'phone' => '+260 977 000 00' . (count($profiles) + 1),
                'address' => $address,
                'status' => 'approved',
                'is_active' => true,
                'verification_status' => BusinessProfile::VERIFICATION_APPROVED,
                'verified_at' => now(),
                'standing' => BusinessProfile::STANDING_GOOD,
                'annual_fee' => $tier?->annual_fee ?? 0,
                'subscription_expiry' => now()->endOfYear()->toDateString(),
            ]);
        }

        $this->command?->info(count($profiles) . ' sample businesses ready (one per sector).');

        return $profiles;
    }

    private function seedEvents(): void
    {
        $events = [
            [
                'title' => 'Livingstone Business Expo ' . now()->addMonths(2)->year,
                'type' => 'Expo',
                'event_date' => now()->addMonths(2)->startOfWeek()->addDays(3),
                'event_end_date' => now()->addMonths(2)->startOfWeek()->addDays(5),
                'description' => "Three days of exhibitions, B2B matchmaking and product showcases from Livingstone's businesses.\n\nBook a stand through the Chamber secretariat.",
                'image_url' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1600&q=80',
            ],
            [
                'title' => 'MSME Financial Management Workshop',
                'type' => 'Workshop',
                'event_date' => now()->addWeeks(3)->startOfWeek()->addDays(2),
                'description' => 'A practical half-day workshop on bookkeeping, cash flow and preparing for business finance. Open to all members.',
                'image_url' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1600&q=80',
            ],
            [
                'title' => 'Quarterly General Members Meeting',
                'type' => 'Meeting',
                'event_date' => now()->addWeeks(5)->startOfWeek()->addDays(4),
                'description' => 'Council update on the 2027–2030 Strategic Plan, membership matters and member questions. All paid-up members are welcome.',
                'image_url' => 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&w=1600&q=80',
            ],
            [
                'title' => 'Chamber Launches New Member Portal',
                'type' => 'News',
                'event_date' => now()->subDays(3),
                'description' => "Members can now register, pay subscriptions, post opportunities and manage their directory listing online.\n\nSign in or join the Chamber to get started.",
                'image_url' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1600&q=80',
            ],
        ];

        foreach ($events as $event) {
            ChamberEvent::firstOrCreate(['title' => $event['title']], $event);
        }

        $this->command?->info('News, workshop, expo and meeting ready.');
    }

    /**
     * Sample opportunities whose applications are handled on the platform (apply form, CV upload,
     * applicant inbox, tracking), not by email. Created directly, so no notification emails go out.
     */
    private function seedJob(User $admin, ?BusinessProfile $business): void
    {
        $owner = $business?->user ?? $admin;
        $organisation = $business?->company_name ?? 'Livingstone Chamber of Commerce & Industry';

        $this->platformListing($admin, $owner, [
            'title' => 'Front Office Supervisor',
            'summary' => 'Lead the reception team at a Livingstone lodge.',
            'description' => '<p>We are looking for an experienced Front Office Supervisor to lead our reception team.</p>'
                . '<p><strong>Requirements</strong></p><ul><li>Diploma in Hospitality Management or similar</li>'
                . "<li>At least 2 years' front office experience</li><li>Excellent customer service and communication skills</li></ul>",
            'opportunity_type' => 'job',
            'organization' => $organisation,
            'work_mode' => 'on_site',
            'location' => 'Livingstone',
            'deadline' => now()->addDays(30)->toDateString(),
            'form_fields' => [
                ['label' => 'Years of front office experience', 'type' => 'number', 'required' => true],
                ['label' => 'Why do you want this role?', 'type' => 'textarea', 'required' => false],
            ],
            'document_requests' => [
                ['label' => 'CV', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true],
                ['label' => 'Cover letter', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => false],
            ],
        ]);

        $this->platformListing($admin, $owner, [
            'title' => 'Licensed Tour Guide (Seasonal)',
            'summary' => 'Guide visitors around Mosi-oa-Tunya and the Victoria Falls this peak season.',
            'description' => '<p>We are hiring licensed tour guides for the peak tourist season to lead guided walks at the Victoria Falls, '
                . 'sunset cruises and town tours.</p><p><strong>You will need</strong></p><ul>'
                . '<li>A valid Zambia Tourism Agency (ZTA) tour guide licence</li><li>Good spoken English; a second language is a plus</li>'
                . '<li>First aid training</li><li>Knowledge of Livingstone\'s history, wildlife and culture</li></ul>'
                . '<p>Shortlisted applicants will be invited for an interview and a short practical guiding session.</p>',
            'opportunity_type' => 'job',
            'organization' => $organisation,
            'work_mode' => 'on_site',
            'location' => 'Livingstone',
            'compensation' => 'Daily rate plus tips',
            'deadline' => now()->addDays(21)->toDateString(),
            'form_fields' => [
                ['label' => 'ZTA licence number', 'type' => 'text', 'required' => true],
                ['label' => 'Languages you speak', 'type' => 'text', 'required' => true],
                ['label' => 'Years of guiding experience', 'type' => 'number', 'required' => true],
                ['label' => 'Available for the whole season?', 'type' => 'select', 'options' => 'Yes, No - part of it', 'required' => true],
                ['label' => 'I hold a current first aid certificate', 'type' => 'checkbox', 'required' => false],
            ],
            'document_requests' => [
                ['label' => 'CV', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true],
                ['label' => 'ZTA licence', 'accepted_types' => 'any_archive', 'max_size_mb' => 5, 'required' => true],
            ],
        ]);

        $this->command?->info('Sample jobs ready (applications handled on the platform).');
    }

    /**
     * Create the listing, or switch an existing sample listing over to on-platform applications
     * (e.g. one moved from the old Opportunities section that took applications by email).
     */
    private function platformListing(User $admin, User $owner, array $data): void
    {
        $listing = JobListing::withTrashed()->where('title', $data['title'])->first();

        if ($listing && $listing->effectiveApplicationMode()->value === 'platform_form') {
            return; // already managed on the platform; leave any edits alone
        }

        $listing ??= new JobListing;
        $listing->fill([
            ...$data,
            'application_mode' => 'platform_form',
            'application_email' => null,
            'application_email_subject' => null,
            'external_url' => null,
            'required_documents_checklist' => null,
            'application_instructions' => null,
        ]);
        if (! $listing->exists) {
            $listing->owner()->associate($owner);
            $listing->submitted_at = now();
        }
        $listing->status = 'published';
        $listing->approved_at ??= now();
        $listing->approved_by ??= $admin->id;
        $listing->deleted_at = null;
        $listing->save();
    }

    private function seedMemberStatement(?BusinessProfile $business): void
    {
        if (! $business) {
            return;
        }

        Statement::firstOrCreate(['kind' => Statement::KIND_MEMBER, 'business_profile_id' => $business->id], [
            'name' => 'Lodge Management',
            'role' => 'General Manager',
            'organisation' => $business->company_name,
            'heading' => 'Why we are proud members',
            'message' => "Being part of the Chamber connects us with other businesses in Livingstone and gives us a voice on the issues that affect tourism.\n\nThe workshops and networking events have helped our team grow, and the directory brings us new partners every season.",
            'photo_path' => '/images/leader/woman.png',
            'sort' => 10,
            'is_active' => true,
        ]);

        $this->command?->info('Sample member statement ready.');
    }
}
