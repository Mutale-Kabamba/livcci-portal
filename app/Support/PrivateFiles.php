<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Member documents and proofs of payment: kept off the public disk and opened only through
 * short-lived signed links (route "files.show", which also requires a signed-in user).
 *
 * The disk is DOCUMENTS_DISK (default "local" = storage/app/private). On Laravel Cloud, attach a
 * private bucket and point DOCUMENTS_DISK at it so files survive deploys.
 *
 * Files uploaded before the move may still sit on the public disk; they are found there until
 * `php artisan documents:make-private` has moved them.
 */
class PrivateFiles
{
    /** Folders whose files are private. Only these can be opened through files.show. */
    public const FOLDERS = ['documents', 'proof-payments', 'proof-of-payments'];

    /** How long a link stays valid. */
    public const LINK_MINUTES = 120;

    public static function disk(): string
    {
        return (string) config('filesystems.documents_disk', 'local');
    }

    public static function storage(): Filesystem
    {
        return Storage::disk(self::disk());
    }

    public static function isPrivatePath(?string $path): bool
    {
        $path = self::normalize($path);

        return $path !== null
            && ! str_contains($path, '..')
            && Str::startsWith($path, array_map(fn ($f) => $f . '/', self::FOLDERS));
    }

    /** A signed, expiring link for a private file; null for blank paths. */
    public static function url(?string $path): ?string
    {
        $path = self::normalize($path);
        if ($path === null) {
            return null;
        }

        if (! self::isPrivatePath($path)) {
            return PublicFile::url($path);
        }

        return URL::temporarySignedRoute('files.show', now()->addMinutes(self::LINK_MINUTES), ['path' => $path], absolute: false);
    }

    /** Stream the file inline, from the private disk or (not yet moved) the public disk. */
    public static function response(string $path): Response
    {
        $path = (string) self::normalize($path);
        abort_unless(self::isPrivatePath($path), 404);

        foreach ([self::disk(), 'public'] as $disk) {
            $storage = Storage::disk($disk);
            if ($storage->exists($path)) {
                return $storage->response($path, basename($path), [
                    'Cache-Control' => 'private, no-store',
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]);
            }
        }

        abort(404);
    }

    /** A local filesystem path for reading the file (copies remote files to a temp file). */
    public static function localPath(string $path): ?string
    {
        $path = (string) self::normalize($path);

        foreach ([self::disk(), 'public'] as $disk) {
            $storage = Storage::disk($disk);
            if (! $storage->exists($path)) {
                continue;
            }
            if (config("filesystems.disks.{$disk}.driver") === 'local') {
                return $storage->path($path);
            }

            $tmp = tempnam(sys_get_temp_dir(), 'doc') . '.' . pathinfo($path, PATHINFO_EXTENSION);
            file_put_contents($tmp, $storage->get($path));

            return $tmp;
        }

        return null;
    }

    /** Strip a leading "/storage/" or full public URL so stored values of any age compare the same. */
    public static function normalize(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $path = (string) $path;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }

        return ltrim(preg_replace('#^/?storage/#', '', $path), '/');
    }
}
