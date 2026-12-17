<?php

namespace App\Filament\Resources\TreasurerReports\Pages;

use App\Filament\Resources\TreasurerReports\TreasurerReportResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewTreasurerReport extends ViewRecord
{
    protected static string $resource = TreasurerReportResource::class;

    public function getTitle(): string|Htmlable
    {
        return "Treasurer's report · FY " . $this->getRecord()->financialYear->year;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('Download PDF')->icon(Heroicon::OutlinedPrinter)
                ->action(fn () => TreasurerReportResource::pdf($this->getRecord())),
            EditAction::make(),
        ];
    }
}
