<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_years', function (Blueprint $table) {
            $table->json('closing_snapshot')->nullable()->after('closed_at');
            $table->string('auditor_name')->nullable();
            $table->string('audit_opinion', 20)->nullable(); // unmodified | qualified | adverse | disclaimer
            $table->date('audit_signed_on')->nullable();
            $table->string('audit_report_path')->nullable();
            $table->string('audited_statements_path')->nullable();
            $table->foreignId('audited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('audited_at')->nullable();
        });

        Schema::create('treasurer_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft | final
            $table->date('presented_on')->nullable();
            $table->string('presented_by')->nullable();
            $table->text('introduction')->nullable();
            $table->text('highlights')->nullable();
            $table->text('challenges')->nullable();
            $table->text('outlook')->nullable();
            $table->text('recommendations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasurer_reports');
        Schema::table('financial_years', function (Blueprint $table) {
            $table->dropConstrainedForeignId('audited_by');
            $table->dropColumn(['closing_snapshot', 'auditor_name', 'audit_opinion', 'audit_signed_on', 'audit_report_path', 'audited_statements_path', 'audited_at']);
        });
    }
};
