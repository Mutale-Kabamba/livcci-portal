<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Constitution 8.1 position key, e.g. president, vice_president_admin, member_at_large, trustee
            $table->string('position', 50)->index();
            $table->string('portfolio')->nullable();
            $table->string('gender', 10)->nullable();
            $table->json('contact')->nullable();
            $table->string('photo_url')->nullable();
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('committees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('chairperson')->nullable();
            $table->text('terms_of_reference')->nullable();
            $table->json('members')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committees');
        Schema::dropIfExists('board_members');
    }
};
