<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annual operating budgets: prepared by the Treasurer, approved by the Board, then by the AGM.
 * A revision is a new version; approving it supersedes the previous approved version.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('name');
            $table->string('status', 20)->default('draft')->index(); // draft | board_approved | agm_approved | superseded
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('board_approved_on')->nullable();
            $table->string('board_resolution_ref')->nullable();
            $table->date('agm_approved_on')->nullable();
            $table->string('agm_minute_ref')->nullable();
            $table->foreignId('revision_of_id')->nullable()->constrained('budgets')->nullOnDelete();
            $table->timestamps();

            $table->unique(['year', 'version']);
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('cost_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('strategic_pillar_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2); // annual
            $table->json('monthly'); // 12 amounts, January first; they add up to amount
            $table->timestamps();

            $table->index(['budget_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budgets');
    }
};
