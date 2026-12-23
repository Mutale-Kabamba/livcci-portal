<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Point bundled leader photos at the small WebP copies (public/images/leader/*.webp). */
    public function up(): void
    {
        foreach (['board_members' => 'photo_url', 'statements' => 'photo_path'] as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)->where($column, 'like', '/images/leader/%')->get(['id', $column])
                ->each(function ($row) use ($table, $column) {
                    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $row->{$column});
                    if ($webp !== $row->{$column} && is_file(public_path(ltrim($webp, '/')))) {
                        DB::table($table)->where('id', $row->id)->update([$column => $webp]);
                    }
                });
        }

        \App\Services\ChamberContentService::flush();
    }

    public function down(): void
    {
        // The original files are kept, so nothing needs undoing.
    }
};
