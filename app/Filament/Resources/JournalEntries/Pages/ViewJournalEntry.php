<?php

namespace App\Filament\Resources\JournalEntries\Pages;

use App\Filament\Resources\JournalEntries\JournalEntryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewJournalEntry extends ViewRecord
{
    protected static string $resource = JournalEntryResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->number ?? 'Draft journal entry';
    }

    private function reloadPage(): void
    {
        $this->redirect(JournalEntryResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    protected function getHeaderActions(): array
    {
        return [
            JournalEntryResource::postAction()->after(fn () => $this->reloadPage()),
            JournalEntryResource::reverseAction()->after(fn () => $this->reloadPage()),
            EditAction::make()->label('Edit draft'),
        ];
    }
}
