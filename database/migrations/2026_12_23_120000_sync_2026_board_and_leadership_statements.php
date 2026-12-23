<?php

use App\Models\BoardMember;
use App\Models\SiteContent;
use App\Models\Statement;
use App\Services\ChamberContentService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $termStart = '2026-12-01';
        $termEnd = '2028-11-30';

        $newBoard = [
            ['name' => 'Anthony Ranjan', 'position' => 'president', 'gender' => 'male', 'photo_url' => '/images/leader/Ranjan.webp'],
            ['name' => 'Banwell Mwila', 'position' => 'immediate_past_president', 'gender' => 'male', 'photo_url' => '/images/leader/Banwell.webp'],
            ['name' => 'Dickson Mwika', 'position' => 'vice_president_admin', 'gender' => 'male', 'photo_url' => '/images/leader/Dickson.webp'],
            ['name' => 'Ruth Hensen', 'position' => 'vice_president_commerce', 'gender' => 'female', 'photo_url' => '/images/leader/Ruth.webp'],
            ['name' => 'Jehoram Mwila', 'position' => 'council_secretary', 'gender' => 'male', 'photo_url' => null],
            ['name' => 'Mutale Kabamba', 'position' => 'treasurer', 'gender' => 'male', 'photo_url' => '/images/leader/Kabamba.webp'],
            ['name' => 'Alex Muketoi', 'position' => 'member_at_large', 'gender' => 'male', 'photo_url' => '/images/leader/Alex.webp'],
            ['name' => 'Sydney Sinkamba', 'position' => 'member_at_large', 'gender' => 'male', 'photo_url' => null],
            ['name' => 'Fred Mubita', 'position' => 'member_at_large', 'gender' => 'male', 'photo_url' => null],
            ['name' => 'Peter Katebe', 'position' => 'member_at_large', 'gender' => 'male', 'photo_url' => null],
        ];

        $keepIds = [];

        foreach ($newBoard as $i => $row) {
            $member = BoardMember::query()->where('name', $row['name'])->first();

            if ($member) {
                $member->update([
                    'position' => $row['position'],
                    'gender' => $row['gender'],
                    'photo_url' => $row['photo_url'] ?: $member->photo_url,
                    'term_start' => $termStart,
                    'term_end' => $termEnd,
                    'sort' => $i,
                    'is_active' => true,
                ]);
            } else {
                $member = BoardMember::create([
                    'name' => $row['name'],
                    'position' => $row['position'],
                    'gender' => $row['gender'],
                    'photo_url' => $row['photo_url'],
                    'term_start' => $termStart,
                    'term_end' => $termEnd,
                    'sort' => $i,
                    'is_active' => true,
                ]);
            }

            $keepIds[] = $member->id;
        }

        // Deactivate any previous-term board members so only the 2026–2028 Board displays on the public site.
        BoardMember::query()->whereNotIn('id', $keepIds)->update(['is_active' => false]);

        // Update Leadership hero badge to December 2026
        $hero = SiteContent::query()->where('page', 'leadership')->where('section', 'hero')->first();
        if ($hero && is_array($hero->content)) {
            $content = $hero->content;
            $content['badge'] = 'Elected December 2026';
            $hero->update(['content' => $content]);
        }

        // Sync President's primary leadership statement & ensure dynamic slider has multiple published slides
        $president = BoardMember::query()->where('name', 'Anthony Ranjan')->first();
        $vpAdmin = BoardMember::query()->where('name', 'Dickson Mwika')->first();
        $vpCommerce = BoardMember::query()->where('name', 'Ruth Hensen')->first();

        $primaryStatement = Statement::query()
            ->where('kind', Statement::KIND_LEADER)
            ->orderBy('sort')
            ->orderBy('id')
            ->first();

        $presidentPayload = [
            'kind' => Statement::KIND_LEADER,
            'board_member_id' => $president?->id,
            'name' => $president?->name ?? 'Anthony Ranjan',
            'role' => 'President – LivCCI',
            'heading' => 'Welcome from the President',
            'greeting' => 'Dear Members and Partners,',
            'message' => "It is with great pleasure that I welcome you to the Livingstone Chamber of Commerce and Industry. As the economic heartbeat of southern Zambia, our organization serves as a vital bridge between government, business, and communities.\n\nTogether, we champion policy reforms, facilitate trade missions, and empower entrepreneurs to achieve their dreams. Whether you're a startup, SME, or established corporation, we're here to support your growth journey.",
            'photo_path' => '/images/leader/Ranjan.webp',
            'sort' => 0,
            'is_active' => true,
        ];

        if ($primaryStatement) {
            $primaryStatement->update($presidentPayload);
        } else {
            Statement::create($presidentPayload);
        }

        // Ensure at least 3 active statements exist so the home page Leadership message slider cycles dynamically.
        if (Statement::published()->count() < 2) {
            if ($vpAdmin) {
                Statement::firstOrCreate(
                    ['kind' => Statement::KIND_LEADER, 'board_member_id' => $vpAdmin->id],
                    [
                        'name' => $vpAdmin->name,
                        'role' => 'Vice President (Administration) – LivCCI',
                        'heading' => 'Strengthening Member Services',
                        'greeting' => 'To Our Business Community,',
                        'message' => "A strong Chamber starts with responsive, transparent service to every member. We are modernising our member portal, streamlining verification and renewals, and building direct support desks for MSMEs and corporates alike.\n\nOur Secretariat and Board remain open to your ideas, feedback, and collaboration as we build a more resilient Livingstone economy.",
                        'photo_path' => '/images/leader/Dickson.webp',
                        'sort' => 10,
                        'is_active' => true,
                    ],
                );
            }

            if ($vpCommerce) {
                Statement::firstOrCreate(
                    ['kind' => Statement::KIND_LEADER, 'board_member_id' => $vpCommerce->id],
                    [
                        'name' => $vpCommerce->name,
                        'role' => 'Vice President (Commerce) – LivCCI',
                        'heading' => 'Growing Trade & Investment in Livingstone',
                        'greeting' => 'Dear Entrepreneurs & Investors,',
                        'message' => "Livingstone sits at a unique crossroads of tourism, cross-border logistics, agriculture, and emerging digital enterprise. Through B2B matchmaking, sector clusters, and public-private dialogue, LivCCI is unlocking new market opportunities for local businesses.\n\nWe invite every enterprise in Livingstone to join the Chamber, showcase in our directory, and grow with us.",
                        'photo_path' => '/images/leader/Ruth.webp',
                        'sort' => 20,
                        'is_active' => true,
                    ],
                );
            }
        }

        ChamberContentService::flush();
    }

    public function down(): void
    {
        // Data sync migration — intentionally no destructive rollback.
    }
};
