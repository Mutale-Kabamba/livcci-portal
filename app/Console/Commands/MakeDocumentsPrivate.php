<?php

namespace App\Console\Commands;

use App\Support\PrivateFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Move member documents and proofs of payment from the public disk to the private documents disk.
 * Paths stay the same, so no database change is needed. Safe to run more than once.
 */
class MakeDocumentsPrivate extends Command
{
    protected $signature = 'documents:make-private {--dry-run : List what would move without moving it}';

    protected $description = 'Move member documents and proofs of payment off the public disk';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = PrivateFiles::storage();
        $moved = $skipped = $failed = 0;

        foreach (PrivateFiles::FOLDERS as $folder) {
            foreach ($public->allFiles($folder) as $path) {
                if ($this->option('dry-run')) {
                    $this->line("would move {$path}");
                    $moved++;

                    continue;
                }

                if ($private->exists($path) && $private->size($path) === $public->size($path)) {
                    $public->delete($path);
                    $skipped++;

                    continue;
                }

                $stream = $public->readStream($path);
                $ok = $stream && $private->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }

                if ($ok && $private->exists($path)) {
                    $public->delete($path);
                    $moved++;
                } else {
                    $this->error("Could not move {$path}");
                    $failed++;
                }
            }
        }

        $verb = $this->option('dry-run') ? 'Would move' : 'Moved';
        $this->info("{$verb} {$moved} file(s) to the '" . PrivateFiles::disk() . "' disk" . ($skipped ? ", {$skipped} already there" : '') . ($failed ? ", {$failed} failed" : '') . '.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
