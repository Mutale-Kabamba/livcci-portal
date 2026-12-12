<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-time registration fee charged on a new member's first invoice, tracked apart from the
 * annual subscription (annual_fee / total_paid). Existing members default to 0: nothing owed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->decimal('registration_fee', 10, 2)->default(0)->after('annual_fee');
            $table->decimal('registration_fee_paid', 10, 2)->default(0)->after('registration_fee');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['registration_fee', 'registration_fee_paid']);
        });
    }
};
