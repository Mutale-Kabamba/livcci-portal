<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_subscriptions', function (Blueprint $table) {
            // 1 January for renewals (16.2.2); the joining date for a member's first year.
            $table->date('due_date')->nullable()->after('year');
        });

        DB::table('membership_subscriptions')->whereNull('due_date')->update([
            'due_date' => DB::raw("CONCAT(`year`, '-01-01')"),
        ]);
    }

    public function down(): void
    {
        Schema::table('membership_subscriptions', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
    }
};
