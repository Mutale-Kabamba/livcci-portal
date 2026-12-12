<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PaymentSettlementService writes 'Partially Paid' and queries 'Pending Verification', but the
 * column only allowed Unpaid/Paid (non-strict MySQL silently stored an empty string).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->enum('status', ['Unpaid', 'Pending Verification', 'Partially Paid', 'Paid'])->default('Unpaid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->enum('status', ['Unpaid', 'Paid'])->default('Unpaid')->change();
        });
    }
};
