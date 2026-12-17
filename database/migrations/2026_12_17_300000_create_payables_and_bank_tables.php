<?php

use App\Support\Finance\DefaultChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spending and bank: payees, payment vouchers (approved, then released under two signatures),
 * bank accounts, imported bank statements and reconciliations.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Authorised bank signatories (Constitution: payments need two signatures).
        Schema::table('board_members', function (Blueprint $table) {
            $table->boolean('is_bank_signatory')->default(false)->after('is_active');
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('account_id')->unique()->constrained()->restrictOnDelete(); // its ledger account
            $table->string('kind', 20)->default('bank'); // bank | cash | mobile
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('branch')->nullable();
            $table->string('currency', 3)->default('ZMW');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind', 20)->default('supplier'); // supplier | staff | board | other
            $table->string('tpin', 30)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('mobile_money_number', 40)->nullable();
            $table->foreignId('default_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // PV-2027-00001
            $table->date('voucher_date');
            $table->foreignId('payee_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete(); // paid from
            $table->string('description');
            $table->decimal('amount', 14, 2)->default(0); // sum of the lines
            $table->string('status', 20)->default('draft')->index(); // draft | approved | paid | cancelled | void
            $table->string('payee_invoice_ref')->nullable();
            $table->string('supporting_document_path')->nullable();
            $table->string('board_resolution_ref')->nullable(); // needed above the approval limit
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            // Release (payment register)
            $table->string('payment_method', 20)->nullable(); // cheque | eft | cash | mobile_money
            $table->string('payment_reference')->nullable(); // cheque or transaction number
            $table->date('paid_on')->nullable();
            $table->foreignId('signatory_one_id')->nullable()->constrained('board_members')->nullOnDelete();
            $table->foreignId('signatory_two_id')->nullable()->constrained('board_members')->nullOnDelete();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->text('status_reason')->nullable(); // why cancelled / voided
            $table->timestamps();
        });

        Schema::create('payment_voucher_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });

        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->date('transaction_date')->index();
            $table->string('description')->nullable();
            $table->string('reference')->nullable();
            $table->decimal('amount', 14, 2); // + money in, - money out
            $table->decimal('balance', 14, 2)->nullable();
            $table->string('import_batch', 40)->nullable()->index();
            $table->string('fingerprint', 64); // skips the same line when a statement is imported twice
            $table->string('status', 20)->default('unmatched')->index(); // unmatched | matched | ignored
            $table->foreignId('journal_line_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->timestamps();

            $table->unique(['bank_account_id', 'fingerprint']);
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->date('statement_date');
            $table->decimal('statement_balance', 14, 2);
            $table->decimal('ledger_balance', 14, 2);
            $table->decimal('unpresented_payments', 14, 2)->default(0);
            $table->decimal('uncleared_receipts', 14, 2)->default(0);
            $table->decimal('difference', 14, 2)->default(0);
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // A bank account for each money account in the chart of accounts.
        DefaultChartOfAccounts::install();
        $now = now();
        foreach ([['bank', 'Bank: current account', 'bank'], ['lenco', 'Lenco collections account', 'mobile'], ['cash', 'Petty cash', 'cash']] as [$key, $name, $kind]) {
            $accountId = DB::table('accounts')->where('system_key', $key)->value('id');
            if ($accountId && ! DB::table('bank_accounts')->where('account_id', $accountId)->exists()) {
                DB::table('bank_accounts')->insert([
                    'name' => $name, 'account_id' => $accountId, 'kind' => $kind, 'currency' => 'ZMW',
                    'bank_name' => $key === 'lenco' ? 'Lenco' : null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('payment_voucher_lines');
        Schema::dropIfExists('payment_vouchers');
        Schema::dropIfExists('payees');
        Schema::dropIfExists('bank_accounts');
        Schema::table('board_members', fn (Blueprint $table) => $table->dropColumn('is_bank_signatory'));
    }
};
