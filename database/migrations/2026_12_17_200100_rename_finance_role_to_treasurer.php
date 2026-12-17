<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The Treasurer takes over the Finance officer role (one finance role with full rights). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['finance', 'finance_officer'])->update(['role' => 'treasurer']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'treasurer')->update(['role' => 'finance_officer']);
    }
};
