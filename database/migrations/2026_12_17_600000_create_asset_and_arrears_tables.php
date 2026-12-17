<?php

use App\Support\Finance\DefaultChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->string('tag')->unique();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('supplier')->nullable();
            $table->string('location')->nullable();
            $table->string('custodian')->nullable();
            $table->date('acquired_on');
            $table->decimal('cost', 14, 2);
            $table->decimal('residual_value', 14, 2)->default(0);
            $table->string('method')->default('straight_line'); // straight_line | reducing_balance | none
            $table->decimal('useful_life_years', 5, 2)->nullable();
            $table->decimal('rate', 6, 2)->nullable(); // % a year, reducing balance
            // How the purchase came into the books: existing (already posted), opening, bank, payables.
            $table->string('acquisition_source')->default('existing');
            $table->foreignId('bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->date('opening_date')->nullable();
            $table->decimal('opening_accumulated_depreciation', 14, 2)->default(0);
            $table->foreignId('acquisition_journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('grant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('insurer')->nullable();
            $table->string('policy_number')->nullable();
            $table->decimal('insured_value', 14, 2)->nullable();
            $table->date('insurance_expires_on')->nullable();
            $table->string('status')->default('active'); // active | disposed | written_off
            $table->date('disposed_on')->nullable();
            $table->decimal('disposal_proceeds', 14, 2)->nullable();
            $table->string('disposal_reason')->nullable();
            $table->foreignId('disposal_journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'insurance_expires_on']);
        });

        Schema::create('depreciation_runs', function (Blueprint $table) {
            $table->id();
            $table->date('period_end')->unique();
            $table->decimal('total', 14, 2);
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('depreciation_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('depreciation_run_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period_end');
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });

        Schema::table('membership_subscriptions', function (Blueprint $table) {
            $table->decimal('amount_written_off', 12, 2)->default(0)->after('amount_paid');
            $table->timestamp('written_off_at')->nullable()->after('paid_in_full_at');
            $table->string('write_off_reference')->nullable()->after('written_off_at');
        });

        DefaultChartOfAccounts::install();
    }

    public function down(): void
    {
        Schema::table('membership_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['amount_written_off', 'written_off_at', 'write_off_reference']);
        });
        Schema::dropIfExists('depreciation_charges');
        Schema::dropIfExists('depreciation_runs');
        Schema::dropIfExists('fixed_assets');
    }
};
