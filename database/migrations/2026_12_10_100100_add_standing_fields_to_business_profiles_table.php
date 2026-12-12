<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->foreignId('membership_tier_id')->nullable()->after('membership_type')
                ->constrained('membership_tiers')->nullOnDelete();
            $table->string('membership_class', 30)->default('chamber')->after('membership_tier_id');
            // good_standing | voting_suspended | suspended | terminated | honorary | pending
            $table->string('standing', 30)->default('pending')->after('status')->index();
            $table->timestamp('voting_suspended_at')->nullable()->after('standing');
            $table->timestamp('suspended_at')->nullable()->after('voting_suspended_at');
            $table->timestamp('default_notice_at')->nullable()->after('suspended_at');
            $table->timestamp('terminated_at')->nullable()->after('default_notice_at');
            $table->date('reinstatement_deadline')->nullable()->after('terminated_at');
            $table->date('payment_plan_until')->nullable()->after('reinstatement_deadline');
            $table->foreignId('payment_plan_approved_by')->nullable()->after('payment_plan_until')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_tier_id');
            $table->dropConstrainedForeignId('payment_plan_approved_by');
            $table->dropColumn([
                'membership_class', 'standing', 'voting_suspended_at', 'suspended_at',
                'default_notice_at', 'terminated_at', 'reinstatement_deadline', 'payment_plan_until',
            ]);
        });
    }
};
