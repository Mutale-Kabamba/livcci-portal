<?php

namespace App\Filament\JobModule\Pages;

use App\Filament\JobModule\JobListingResource;
use Thinker\JobModule\Filament\Resources\JobListings\Pages\ListJobListings as BasePage;

class ListJobListings extends BasePage
{
    protected static string $resource = JobListingResource::class;
}
