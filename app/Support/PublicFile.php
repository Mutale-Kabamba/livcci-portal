<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Browser links to files on the public disk. Root-relative ("/storage/..."), so they open on whatever
 * host the portal is browsed from (APP_URL may say localhost while the browser uses 127.0.0.1 or a domain).
 * Use Storage::url() instead where an absolute URL is required (emails, PDFs).
 */
class PublicFile
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }

        return parse_url(Storage::disk('public')->url($path), PHP_URL_PATH) ?: '/storage/' . ltrim($path, '/');
    }
}
