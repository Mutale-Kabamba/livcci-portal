<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statements', function (Blueprint $table) {
            $table->id();
            $table->string('kind')->default('leader')->index(); // leader | member
            $table->string('heading')->nullable();
            $table->string('greeting')->nullable();
            $table->text('message');
            $table->string('name');
            $table->string('role')->nullable();
            $table->string('organisation')->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('board_member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statements');
    }
};
