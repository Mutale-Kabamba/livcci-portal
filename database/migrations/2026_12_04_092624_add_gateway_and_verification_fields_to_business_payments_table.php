<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_payments', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('profile_id')->constrained('invoices')->nullOnDelete();
            $table->string('gateway', 30)->default('manual')->after('payment_method')->index();
            $table->string('gateway_reference')->nullable()->unique()->after('gateway');
            $table->string('status', 30)->default('verified')->after('gateway_reference')->index();
            $table->string('proof_of_payment_path')->nullable()->after('receipt_pdf_path');
            $table->json('gateway_payload')->nullable()->after('proof_of_payment_path');
            $table->foreignId('verified_by')->nullable()->after('gateway_payload')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('business_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'gateway',
                'gateway_reference',
                'status',
                'proof_of_payment_path',
                'gateway_payload',
                'verified_at',
                'rejection_reason',
            ]);
        });
    }
};
