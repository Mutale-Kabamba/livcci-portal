<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chamber documents shown on the public Publications page. Separate from is_public, which
 * means "visible to members" in the portal. Starts on only for the governance documents
 * already shown publicly on the About page (chamber Policy documents visible to members).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_documents', function (Blueprint $table) {
            $table->boolean('show_on_website')->default(false)->after('is_public');
        });

        DB::table('portal_documents')
            ->where('scope', 'chamber')
            ->where('category', 'Policy')
            ->where('is_public', true)
            ->update(['show_on_website' => true]);
    }

    public function down(): void
    {
        Schema::table('portal_documents', function (Blueprint $table) {
            $table->dropColumn('show_on_website');
        });
    }
};
