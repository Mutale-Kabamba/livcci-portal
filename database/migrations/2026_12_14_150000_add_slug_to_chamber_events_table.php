<?php

use App\Models\ChamberEvent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chamber_events', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
        });

        // Give every existing item its own address.
        DB::table('chamber_events')->orderBy('id')->get(['id', 'title'])->each(function ($row) {
            DB::table('chamber_events')->where('id', $row->id)
                ->update(['slug' => ChamberEvent::uniqueSlug((string) $row->title, $row->id)]);
        });

        Schema::table('chamber_events', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('chamber_events', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
