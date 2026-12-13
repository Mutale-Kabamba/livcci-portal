<?php

namespace App\Filament\JobModule\Pages;

use App\Filament\JobModule\JobListingResource;
use Illuminate\Database\Eloquent\Model;
use App\Support\OpportunityImages;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Thinker\JobModule\Actions\ApprovalAlerts;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Events\ListingSubmitted;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Filament\Resources\JobListings\Pages\EditJobListing as BasePage;

class EditJobListing extends BasePage
{
    protected static string $resource = JobListingResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $image = Arr::pull($data, 'image_path');
        $imageChanged = $image !== $record->image_path;
        $wasPublished = $record->status === ListingStatus::Published;

        $record = parent::handleRecordUpdate($record, $data);

        if (! $imageChanged) {
            return $record;
        }

        $previousImage = $record->image_path;
        $record->forceFill(['image_path' => $image]);

        // A new picture on a live listing is reviewed like any other change (the package only
        // checks its own fields, so it would not catch this).
        $user = auth()->user();
        if ($wasPublished && $record->status === ListingStatus::Published
            && ! JobModule::isAdmin($user) && config('job-module.require_approval', true)) {
            $record->status = ListingStatus::PendingReview;
            $record->submitted_at = now();
            $record->approved_at = null;
            $record->approved_by = null;
            ApprovalAlerts::markSent($record);
            $record->save();
            ListingSubmitted::dispatch($record, true, $user);
        } else {
            $record->save();
        }

        // Remove the replaced picture from storage.
        if (filled($previousImage) && ! str_starts_with($previousImage, 'http')) {
            rescue(fn () => Storage::disk(OpportunityImages::DISK)->delete($previousImage), report: false);
        }

        return $record;
    }
}
