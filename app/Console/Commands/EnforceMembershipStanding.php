<?php

namespace App\Console\Commands;

use App\Services\MembershipStandingService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class EnforceMembershipStanding extends Command
{
    protected $signature = 'membership:enforce-standing
        {--dry-run : Report what would change without saving, invoicing or emailing}
        {--date= : Evaluate as of this date (YYYY-MM-DD), for review}';

    protected $description = 'Open the new subscription year and apply the Constitution\'s good-standing rules (16.2, 7.7.2)';

    public function handle(MembershipStandingService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();

        $this->info(($dryRun ? '[DRY RUN] ' : '').'Evaluating membership standing as of '.$date->toDateString());

        $report = $service->run($date, $dryRun);

        $this->line('Renewals opened: '.count($report['opened']));
        foreach ($report['opened'] as $name) {
            $this->line("  - {$name}");
        }

        if ($report['changes'] === []) {
            $this->line('No standing changes.');
        } else {
            $this->table(['Member', 'From', 'To'], array_map(
                fn ($c) => [$c['profile'], $c['from'], $c['to']],
                $report['changes'],
            ));
        }

        return self::SUCCESS;
    }
}
