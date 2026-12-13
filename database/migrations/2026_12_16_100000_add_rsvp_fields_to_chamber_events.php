<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chamber_events', function (Blueprint $table) {
            // news = a post only (what every existing row is); chamber = run and ticketed by LiVCCI;
            // partner = another organisation's event the chamber helps fill.
            $table->string('kind')->default('news')->after('type')->index();
            $table->dateTime('starts_at')->nullable()->after('event_end_date');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->string('venue')->nullable()->after('ends_at');
            $table->string('venue_map_url')->nullable()->after('venue');

            $table->string('audience')->default('public')->after('venue_map_url');
            $table->json('eligible_tier_ids')->nullable()->after('audience');
            $table->boolean('require_good_standing')->default(false)->after('eligible_tier_ids');

            $table->string('rsvp_status')->default('draft')->after('require_good_standing');
            $table->dateTime('rsvp_opens_at')->nullable()->after('rsvp_status');
            $table->dateTime('rsvp_closes_at')->nullable()->after('rsvp_opens_at');
            $table->unsignedInteger('capacity')->nullable()->after('rsvp_closes_at');
            $table->boolean('waitlist_enabled')->default(false)->after('capacity');
            $table->unsignedInteger('per_business_limit')->nullable()->after('waitlist_enabled');
            $table->decimal('print_fee', 10, 2)->nullable()->after('per_business_limit');

            $table->string('partner_name')->nullable()->after('print_fee');
            $table->string('partner_logo')->nullable()->after('partner_name');
            $table->string('partner_registration_url')->nullable()->after('partner_logo');
            $table->string('partner_contact')->nullable()->after('partner_registration_url');
        });
    }

    public function down(): void
    {
        Schema::table('chamber_events', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn([
                'kind', 'starts_at', 'ends_at', 'venue', 'venue_map_url', 'audience', 'eligible_tier_ids',
                'require_good_standing', 'rsvp_status', 'rsvp_opens_at', 'rsvp_closes_at', 'capacity',
                'waitlist_enabled', 'per_business_limit', 'print_fee', 'partner_name', 'partner_logo',
                'partner_registration_url', 'partner_contact',
            ]);
        });
    }
};
