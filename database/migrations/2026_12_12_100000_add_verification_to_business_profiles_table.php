<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Level 1 approval: the Secretariat confirms a business's details and documents are in order.
 * A business is listed only when this AND payment approval are in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('verification_status', 30)->default('pending')->index()->after('status');
            $table->text('verification_feedback')->nullable()->after('verification_status');
            $table->json('verification_issues')->nullable()->after('verification_feedback');
            $table->timestamp('verified_at')->nullable()->after('verification_issues');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('resubmitted_at')->nullable()->after('verified_by');
        });

        // Businesses already approved keep their place: treat their details as verified.
        DB::table('business_profiles')
            ->where('status', 'approved')
            ->update(['verification_status' => 'approved', 'verified_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'verification_feedback', 'verification_issues', 'verified_at', 'resubmitted_at']);
        });
    }
};
