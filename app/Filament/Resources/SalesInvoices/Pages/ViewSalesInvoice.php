<?php

namespace App\Filament\Resources\SalesInvoices\Pages;

use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewSalesInvoice extends ViewRecord
{
    protected static string $resource = SalesInvoiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Invoice ' . $this->getRecord()->number;
    }

    private function reload(): void
    {
        $this->redirect(SalesInvoiceResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    protected function getHeaderActions(): array
    {
        return [
            SalesInvoiceResource::issueAction()->after(fn () => $this->reload()),
            SalesInvoiceResource::receiveAction()->after(fn () => $this->reload()),
            Action::make('pdf')->label('Download PDF')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function () {
                    $invoice = $this->getRecord()->load(['lines', 'customer', 'receipts', 'event']);
                    $pdf = Pdf::loadView('pdfs.sales-invoice', ['invoice' => $invoice])->setPaper('a4');

                    return response()->streamDownload(fn () => print($pdf->output()), $invoice->number . '.pdf');
                }),
            EditAction::make()->label('Edit draft'),
            SalesInvoiceResource::voidAction()->after(fn () => $this->reload()),
        ];
    }
}
