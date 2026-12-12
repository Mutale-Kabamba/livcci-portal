<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strategic_pillars', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->nullable();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('objective');
            $table->string('tagline')->nullable();
            $table->text('summary')->nullable();
            $table->string('hero_image')->nullable();
            $table->json('outcomes')->nullable();
            $table->json('focus_areas')->nullable();
            $table->json('kpis')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->boolean('is_cross_cutting')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strategic_pillars');
    }
};
