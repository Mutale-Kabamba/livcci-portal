<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->string('check_status', 24)->default('pending')->after('path');
            $table->json('extracted_data')->nullable()->after('check_status');
            $table->json('check_notes')->nullable()->after('extracted_data');
            $table->date('expires_at')->nullable()->after('check_notes');
            $table->timestamp('checked_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->dropColumn([
                'check_status',
                'extracted_data',
                'check_notes',
                'expires_at',
                'checked_at',
            ]);
        });
    }
};
