<?php

namespace App\Console\Commands;

use App\Services\Finance\AutoPostingService;
use Illuminate\Console\Command;

class FinanceBackfill extends Command
{
    protected $signature = 'finance:backfill {--dry-run : Count what would be posted without posting}';

    protected $description = 'Post invoices, approved payments and event sales that are not in the books yet (safe to re-run)';

    public function handle(AutoPostingService $postings): int
    {
        $counts = $postings->backfill((bool) $this->option('dry-run'));

        $this->table(['Kind', $this->option('dry-run') ? 'Would post' : 'Posted'], collect($counts)->map(fn ($n, $k) => [str_replace('_', ' ', $k), $n])->values()->all());

        return $counts['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
