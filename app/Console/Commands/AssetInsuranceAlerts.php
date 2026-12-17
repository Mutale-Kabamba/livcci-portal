<?php

namespace App\Console\Commands;

use App\Mail\AssetInsuranceAlertMail;
use App\Models\FixedAsset;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class AssetInsuranceAlerts extends Command
{
    protected $signature = 'finance:asset-alerts {--days=30 : Warn this many days before cover ends}';

    protected $description = 'Email the Treasurer about assets whose insurance has lapsed or is about to';

    public function handle(): int
    {
        $assets = FixedAsset::insuranceDue((int) $this->option('days'))->orderBy('insurance_expires_on')->get();
        if ($assets->isEmpty()) {
            $this->info('No insurance due.');

            return self::SUCCESS;
        }

        $recipients = User::whereIn('role', User::FINANCE_ROLES)->whereNotNull('email')->get();
        if ($recipients->isEmpty()) {
            $recipients = User::where('is_admin', true)->get()->filter->isSuperAdmin();
        }

        foreach ($recipients as $user) {
            Mail::to($user->email)->send(new AssetInsuranceAlertMail($assets));
        }
        $this->info($assets->count() . ' assets, sent to ' . $recipients->count() . ' people.');

        return self::SUCCESS;
    }
}
