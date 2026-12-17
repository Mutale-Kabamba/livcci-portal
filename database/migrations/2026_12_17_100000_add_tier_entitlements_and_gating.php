<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_tiers', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_event_delegates')->nullable()->after('board_eligible');
            $table->unsignedSmallInteger('max_active_opportunities')->nullable()->after('max_event_delegates');
            $table->string('directory_placement', 20)->default('standard')->after('max_active_opportunities');
            $table->json('features')->nullable()->after('directory_placement');
        });

        Schema::table('event_ticket_types', function (Blueprint $table) {
            $table->json('eligible_tier_ids')->nullable()->after('audience_restriction');
        });

        Schema::table('portal_documents', function (Blueprint $table) {
            $table->json('eligible_tier_ids')->nullable()->after('show_on_website');
        });
    }

    public function down(): void
    {
        Schema::table('portal_documents', function (Blueprint $table) {
            $table->dropColumn('eligible_tier_ids');
        });

        Schema::table('event_ticket_types', function (Blueprint $table) {
            $table->dropColumn('eligible_tier_ids');
        });

        Schema::table('membership_tiers', function (Blueprint $table) {
            $table->dropColumn([
                'max_event_delegates',
                'max_active_opportunities',
                'directory_placement',
                'features',
            ]);
        });
    }
};
