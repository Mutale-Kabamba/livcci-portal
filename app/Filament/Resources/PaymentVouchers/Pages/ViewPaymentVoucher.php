<?php

namespace App\Filament\Resources\PaymentVouchers\Pages;

use App\Filament\Resources\PaymentVouchers\PaymentVoucherResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

class ViewPaymentVoucher extends ViewRecord
{
    protected static string $resource = PaymentVoucherResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Payment voucher ' . $this->getRecord()->number;
    }

    private function reload(): void
    {
        $this->redirect(PaymentVoucherResource::getUrl('view', ['record' => $this->getRecord()]));
    }

    protected function getHeaderActions(): array
    {
        $voucher = $this->getRecord();

        return [
            PaymentVoucherResource::approveAction()->after(fn () => $this->reload()),
            PaymentVoucherResource::releaseAction()->after(fn () => $this->reload()),
            EditAction::make()->label('Edit draft'),
            ActionGroup::make([
                Action::make('print')->label('Print voucher (PDF)')->icon(Heroicon::OutlinedPrinter)
                    ->action(function () use ($voucher) {
                        $voucher->load(['lines.account', 'lines.costCentre', 'payee', 'bankAccount', 'preparer', 'approver', 'signatoryOne', 'signatoryTwo', 'journalEntry']);
                        $pdf = Pdf::loadView('pdfs.payment-voucher', ['voucher' => $voucher])->setPaper('a4');

                        return response()->streamDownload(fn () => print($pdf->output()), $voucher->number . '.pdf');
                    }),
                Action::make('document')->label('Supporting document')->icon(Heroicon::OutlinedPaperClip)
                    ->visible(fn () => filled($voucher->supporting_document_path) && Storage::disk('local')->exists($voucher->supporting_document_path))
                    ->action(fn () => Storage::disk('local')->download($voucher->supporting_document_path)),
                PaymentVoucherResource::cancelAction()->after(fn () => $this->reload()),
                PaymentVoucherResource::voidAction()->after(fn () => $this->reload()),
            ])->label('More')->button()->color('gray'),
        ];
    }
}
