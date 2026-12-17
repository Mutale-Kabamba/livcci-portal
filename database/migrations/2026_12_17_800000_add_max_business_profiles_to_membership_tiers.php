<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Business profiles one member account may list, by tier. */
    public const LIMITS = [
        'tier-0' => 1,
        'tier-1' => 2,
        'tier-2' => 3,
        'tier-3' => 4,
        'tier-4' => 1,
        'honorary' => 1,
    ];

    public function up(): void
    {
        Schema::table('membership_tiers', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_business_profiles')->default(1)->after('max_active_opportunities');
        });

        foreach (self::LIMITS as $code => $limit) {
            DB::table('membership_tiers')->where('code', $code)->update(['max_business_profiles' => $limit]);
        }
    }

    public function down(): void
    {
        Schema::table('membership_tiers', function (Blueprint $table) {
            $table->dropColumn('max_business_profiles');
        });
    }
};
