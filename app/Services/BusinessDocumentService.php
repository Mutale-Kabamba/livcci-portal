<?php

namespace App\Services;

use App\Models\BusinessDocument;
use App\Models\BusinessProfile;
use App\Services\DocumentVerification\DocumentVerifier;
use App\Support\PrivateFiles;
use App\Support\ApplicationRequirements;
use Illuminate\Http\UploadedFile;

/** Stores registration documents for a business, one row per file. */
class BusinessDocumentService
{
    /** Disk the documents are stored on (private). */
    public static function disk(): string
    {
        return PrivateFiles::disk();
    }

    /**
     * Save uploads keyed by document type, e.g. ['lcc_levy_receipt' => [UploadedFile, ...]].
     * Only types that apply to this business's category are kept.
     */
    public function storeUploads(BusinessProfile $profile, array $uploads): void
    {
        $accepted = ApplicationRequirements::accepted($profile->registration_category, $profile->registration_subtype, (bool) $profile->is_tourism);

        foreach ($uploads as $type => $files) {
            if (! in_array($type, $accepted, true)) {
                continue;
            }
            foreach (array_filter((array) $files) as $file) {
                if ($file instanceof UploadedFile) {
                    $this->storeFile($profile, $type, $file);
                }
            }
        }
    }

    public function storeFile(BusinessProfile $profile, string $type, UploadedFile $file): BusinessDocument
    {
        $document = $profile->documents()->create([
            'document_type' => $type,
            'path' => $file->store("documents/{$profile->id}", self::disk()),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return app(DocumentVerifier::class)->verifyDocument($document, $profile);
    }

    /**
     * Sync files already on the documents disk (e.g. from a Filament FileUpload) for each type:
     * keeps listed paths, adds new ones and removes the rest. Types not in $byType are untouched.
     *
     * @param  array<string, string|list<string>|null>  $byType
     * @param  array<string, string>  $originalNames  path => client file name
     */
    public function syncPaths(BusinessProfile $profile, array $byType, array $originalNames = []): void
    {
        $verifier = app(DocumentVerifier::class);

        foreach ($byType as $type => $paths) {
            $paths = array_values(array_filter(array_map(
                fn ($p) => is_string($p) ? $p : null,
                is_array($paths) ? $paths : [$paths]
            )));

            $profile->documents()->where('document_type', $type)->whereNotIn('path', $paths)->delete();
            $existing = $profile->documents()->where('document_type', $type)->pluck('path')->all();

            foreach (array_diff($paths, $existing) as $path) {
                $doc = $profile->documents()->create([
                    'document_type' => $type,
                    'path' => $path,
                    'original_name' => $originalNames[$path] ?? basename($path),
                ]);

                $verifier->verifyDocument($doc, $profile);
            }
        }
    }
}
