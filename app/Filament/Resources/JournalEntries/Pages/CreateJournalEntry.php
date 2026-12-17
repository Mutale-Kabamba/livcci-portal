<?php

namespace App\Filament\Resources\JournalEntries\Pages;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Services\Finance\LedgerService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateJournalEntry extends CreateRecord
{
    protected static string $resource = JournalEntryResource::class;

    protected static ?string $title = 'New journal entry';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(LedgerService::class)->createDraft($data, $data['lines'] ?? [], auth()->user());
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.lines' => collect($e->errors())->flatten()->all()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft saved. Check it, then post it.';
    }
}
