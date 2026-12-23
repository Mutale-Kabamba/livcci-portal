<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** Admin access and role are not mass-assignable, so set them explicitly. */
    protected function handleRecordCreation(array $data): Model
    {
        $user = new User(Arr::except($data, User::ACCESS_FIELDS));
        $user->forceFill(Arr::only($data, User::ACCESS_FIELDS))->save();

        return $user;
    }
}
