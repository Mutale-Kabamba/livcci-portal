<?php

namespace App\Filament\JobModule;

use Filament\Panel;
use Thinker\JobModule\Filament\JobModulePlugin as BasePlugin;
use Thinker\JobModule\Filament\Resources\JobApplications\JobApplicationResource;

/** The package plugin, with LivCCI's listing resource (adds a cover picture). Same id, so JobModulePlugin::get() finds it. */
class JobModulePlugin extends BasePlugin
{
    public function register(Panel $panel): void
    {
        $panel->resources([
            JobListingResource::class,
            JobApplicationResource::class,
        ]);
    }
}
