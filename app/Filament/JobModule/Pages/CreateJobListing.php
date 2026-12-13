<?php

namespace App\Filament\JobModule\Pages;

use App\Filament\JobModule\JobListingResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Thinker\JobModule\Filament\Resources\JobListings\Pages\CreateJobListing as BasePage;

class CreateJobListing extends BasePage
{
    protected static string $resource = JobListingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // The package's SubmitListing only keeps its own fields, so the picture is saved here.
        $image = Arr::pull($data, 'image_path');
        $record = parent::handleRecordCreation($data);

        if (filled($image)) {
            $record->forceFill(['image_path' => $image])->saveQuietly();
        }

        return $record;
    }
}
