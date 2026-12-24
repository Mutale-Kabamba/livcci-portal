<?php

namespace App\Support;

/**
 * Returns inline base64 data URIs for local logo images used in DomPDF templates.
 * Avoids Imagick's "unable to open image 'file:///...'" OpenBlob bug on Linux/Laravel Cloud.
 */
class PdfAssets
{
    /** @var array<string, ?string> */
    private static array $cache = [];

    public static function logoDataUri(string $filename = 'logo.png'): ?string
    {
        if (array_key_exists($filename, self::$cache)) {
            return self::$cache[$filename];
        }

        $path = public_path('images/' . ltrim($filename, '/'));
        if (! is_file($path)) {
            return self::$cache[$filename] = null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $bytes = @file_get_contents($path);
        if ($bytes === false) {
            return self::$cache[$filename] = null;
        }

        return self::$cache[$filename] = 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
