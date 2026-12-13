<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('registration_category')->nullable()->after('member_category')->index();
            $table->string('registration_subtype')->nullable()->after('registration_category');
            $table->boolean('is_tourism')->default(false)->after('registration_subtype');
            $table->string('turnover_bracket')->nullable()->after('annual_turnover');
            $table->string('contact_role')->nullable()->after('contact_person_phone');
        });

        // One row per uploaded file, instead of a column (or JSON key) per document type.
        Schema::create('business_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('document_type')->index();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();

            $table->index(['business_profile_id', 'document_type']);
        });

        // Copy the files already recorded in business_profiles.document_paths.
        DB::table('business_profiles')->whereNotNull('document_paths')->orderBy('id')
            ->each(function ($profile) {
                $paths = json_decode((string) $profile->document_paths, true);
                if (! is_array($paths)) {
                    return;
                }
                foreach ($paths as $type => $path) {
                    foreach ((array) $path as $single) {
                        if (! is_string($single) || trim($single) === '') {
                            continue;
                        }
                        DB::table('business_documents')->insert([
                            'business_profile_id' => $profile->id,
                            'document_type' => (string) $type,
                            'path' => $single,
                            'original_name' => basename($single),
                            'created_at' => $profile->created_at ?? now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_documents');

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropIndex(['registration_category']);
            $table->dropColumn(['registration_category', 'registration_subtype', 'is_tourism', 'turnover_bracket', 'contact_role']);
        });
    }
};
