<?php

namespace App\Filament\Member\Resources\MyBusinessResource\Pages;

use App\Filament\Member\Resources\MyBusinessResource;
use App\Models\BusinessProfile;
use Filament\Resources\Pages\EditRecord;

class EditMyBusiness extends EditRecord
{
    protected static string $resource = MyBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [ResubmitAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $paths = self::documentPaths($this->record);
        foreach (array_keys(MyBusinessResource::DOCUMENTS) as $key) {
            $data["doc_{$key}"] = $paths[$key] ?? null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $paths = self::documentPaths($this->record);
        foreach (array_keys(MyBusinessResource::DOCUMENTS) as $key) {
            if (array_key_exists("doc_{$key}", $data)) {
                $value = $data["doc_{$key}"];
                if (filled($value)) {
                    $paths[$key] = is_array($value) ? reset($value) : $value;
                } else {
                    unset($paths[$key]);
                }
                unset($data["doc_{$key}"]);
            }
        }
        $data['document_paths'] = $paths === [] ? null : json_encode($paths);

        return $data;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->record->verification_status === BusinessProfile::VERIFICATION_CHANGES
            ? 'Saved. Press "Resubmit for review" when you have made all the changes.'
            : 'Saved';
    }

    private static function documentPaths(BusinessProfile $profile): array
    {
        $raw = $profile->document_paths;

        return is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
    }
}
