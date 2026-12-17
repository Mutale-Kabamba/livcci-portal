<?php

namespace App\Filament\Resources\JournalEntries\Pages;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use App\Services\Finance\LedgerService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditJournalEntry extends EditRecord
{
    protected static string $resource = JournalEntryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lines'] = $this->getRecord()->lines()->get()
            ->map(fn ($l) => $l->only(['account_id', 'cost_centre_id', 'business_profile_id', 'description', 'debit', 'credit']))
            ->map(fn ($l) => array_merge($l, ['debit' => (float) $l['debit'] ?: null, 'credit' => (float) $l['credit'] ?: null]))
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(LedgerService::class)->updateDraft($record, $data, $data['lines'] ?? []);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.lines' => collect($e->errors())->flatten()->all()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Delete draft'),
        ];
    }
}
