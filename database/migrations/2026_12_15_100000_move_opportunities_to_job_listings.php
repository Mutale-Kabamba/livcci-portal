<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opportunities now run on thinker/laravel-job-module. Copy the earlier posts into its
 * job_listings table, keeping slugs so shared links still work. The old opportunities table is
 * left in place (unused) as a record; it can be dropped once the move is confirmed.
 */
return new class extends Migration
{
    private const STATUS = ['approved' => 'published', 'pending' => 'pending_review', 'rejected' => 'unpublished'];

    public function up(): void
    {
        if (! Schema::hasTable('opportunities') || ! Schema::hasTable('job_listings')) {
            return;
        }

        $userClass = (new (config('job-module.user_model', \App\Models\User::class)))->getMorphClass();

        DB::table('opportunities')->orderBy('id')->each(function (object $o) use ($userClass): void {
            if (DB::table('job_listings')->where('slug', $o->slug)->exists()) {
                return;
            }

            $mode = filled($o->apply_url) ? 'external_link' : (filled($o->apply_email) ? 'email' : 'platform_form');

            DB::table('job_listings')->insert([
                'owner_type' => $o->submitted_by ? $userClass : null,
                'owner_id' => $o->submitted_by,
                'title' => $o->title,
                'slug' => $o->slug,
                'description' => self::paragraphs((string) $o->description),
                'opportunity_type' => $o->type ?: 'other',
                'organization' => $o->organisation,
                'location' => $o->location,
                'deadline' => $o->deadline,
                'status' => self::STATUS[$o->status] ?? 'pending_review',
                'application_mode' => $mode,
                'application_email' => $mode === 'email' ? $o->apply_email : null,
                'external_url' => $mode === 'external_link' ? $o->apply_url : null,
                'submitted_at' => $o->created_at,
                'approved_at' => $o->status === 'approved' ? ($o->reviewed_at ?? $o->updated_at) : null,
                'approved_by' => $o->status === 'approved' ? $o->reviewed_by : null,
                'created_at' => $o->created_at,
                'updated_at' => $o->updated_at,
            ]);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('opportunities') || ! Schema::hasTable('job_listings')) {
            return;
        }

        DB::table('job_listings')->whereIn('slug', DB::table('opportunities')->pluck('slug'))->delete();
    }

    /** The old posts were plain text; listings hold HTML. */
    private static function paragraphs(string $text): ?string
    {
        $blocks = array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($text)) ?: []));

        return $blocks === [] ? null : implode("\n", array_map(
            fn (string $b) => '<p>' . nl2br(e($b), false) . '</p>',
            $blocks
        ));
    }
};
