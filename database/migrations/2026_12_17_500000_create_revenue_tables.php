<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Non-dues revenue: a catalogue of chargeable services (BDS, sponsorship, advertising, venue hire),
 * sales invoices and receipts for anyone (members or not), and donor-funded grants.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('business_profile_id')->nullable()->unique()->constrained()->nullOnDelete(); // when the customer is a member
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('tpin', 30)->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 20)->default('bds'); // bds | sponsorship | advertising | venue | training | other
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('each');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('member_price', 12, 2)->nullable(); // members in good standing
            $table->foreignId('account_id')->constrained()->restrictOnDelete(); // income account
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // SI-2027-00001
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('chamber_event_id')->nullable()->constrained()->nullOnDelete(); // e.g. EXPO sponsorship
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 20)->default('draft')->index(); // draft | issued | part_paid | paid | void
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 14, 2);
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sales_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // SR-2027-00001
            $table->foreignId('sales_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->date('received_on');
            $table->decimal('amount', 14, 2);
            $table->string('method', 20); // cash | bank_transfer | cheque | mobile_money | lenco
            $table->string('reference')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('grants', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('donor');
            $table->string('reference')->nullable(); // donor's agreement / grant number
            $table->string('status', 20)->default('proposal')->index(); // proposal | awarded | active | closed | declined
            $table->decimal('amount', 14, 2)->default(0); // requested, then awarded
            $table->boolean('is_restricted')->default(true); // funds held as a liability until spent
            $table->decimal('admin_fee_rate', 5, 2)->default(0); // % of direct costs charged as indirect admin fee
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('report_due_on')->nullable();
            $table->foreignId('cost_centre_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('proposal_path')->nullable();
            $table->string('agreement_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('grant_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete(); // expense account
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grant_budget_lines');
        Schema::dropIfExists('grants');
        Schema::dropIfExists('sales_receipts');
        Schema::dropIfExists('sales_invoice_lines');
        Schema::dropIfExists('sales_invoices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('customers');
    }
};
