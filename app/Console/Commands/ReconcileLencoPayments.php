<?php

namespace App\Console\Commands;

use App\Services\LencoPaymentService;
use App\Services\LencoReconciliationService;
use Illuminate\Console\Command;

class ReconcileLencoPayments extends Command
{
    protected $signature = 'payments:reconcile-lenco {--window=48 : Hours during which unfinished checkouts keep being checked}';

    protected $description = 'Confirm unfinished online (Lenco) checkouts with the gateway and approve the ones that were paid.';

    public function handle(LencoPaymentService $lenco, LencoReconciliationService $reconciler): int
    {
        if (! $lenco->isConfigured()) {
            $this->warn('Lenco is not configured; nothing to reconcile.');

            return self::SUCCESS;
        }

        $counts = $reconciler->reconcilePending((int) $this->option('window'));

        $this->info("Confirmed: {$counts['confirmed']} · Not completed: {$counts['abandoned']} · Still waiting: {$counts['waiting']}");

        return self::SUCCESS;
    }
}
