<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A cover picture for each opportunity (LiVCCI addition to thinker/laravel-job-module). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('job-module.tables.listings', 'job_listings'), function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table(config('job-module.tables.listings', 'job_listings'), function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
