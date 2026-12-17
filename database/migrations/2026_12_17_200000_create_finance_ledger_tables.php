<?php

use App\Support\Finance\DefaultChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Books of account (Constitution: the Treasurer keeps proper books of account).
 * Double-entry, accrual basis, financial year January to December.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open')->index(); // open | closed | audited
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20)->index(); // asset | liability | equity | income | expense
            $table->string('subtype', 40)->nullable(); // bank, cash, receivable, fixed_asset, payable, ...
            $table->string('system_key', 60)->nullable()->unique(); // used by automatic postings
            $table->boolean('is_dues')->default(false); // membership income (vs non-dues) for the 45% target
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('cost_centres', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('kind', 20)->default('general'); // general | event | bds | grant
            $table->foreignId('chamber_event_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->nullable()->unique(); // JV-2027-00001, given on posting
            $table->date('entry_date')->index();
            $table->foreignId('financial_year_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->default('manual')->index(); // auto | manual | opening | adjustment | reversal
            $table->string('status', 20)->default('draft')->index(); // draft | posted | reversed
            $table->string('description');
            $table->string('reference')->nullable();
            // Automatic postings: what they came from. Unique per source + event so re-running never double-posts.
            $table->nullableMorphs('source');
            $table->string('source_event', 30)->nullable();
            $table->foreignId('reversal_of_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('reversed_by_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id', 'source_event'], 'journal_entries_source_unique');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            // Debtors sub-ledger: which member a receivable / credit line belongs to.
            $table->foreignId('business_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['account_id', 'journal_entry_id']);
        });

        Schema::create('finance_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->nullableMorphs('subject');
            $table->string('summary');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        DefaultChartOfAccounts::install();
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_audit_logs');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('cost_centres');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('financial_years');
    }
};
