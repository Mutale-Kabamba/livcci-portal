<?php

namespace App\Filament\Resources\BusinessPayments\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class BusinessPaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('profile.company_name')->label('Business')->weight('bold')->icon(Heroicon::OutlinedBuildingOffice2),
                        TextEntry::make('amount')->money('ZMW')->size('lg')->weight('bold'),
                        TextEntry::make('status')->badge()
                            ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', (string) $state)))
                            ->color(fn (?string $state): string => match ($state) {
                                'verified' => 'success', 'pending_verification' => 'warning', 'rejected', 'failed' => 'danger', default => 'gray',
                            }),
                        TextEntry::make('payment_method')->label('Method')->badge()->color('info'),
                        TextEntry::make('payment_date')->label('Paid on')->date('j M Y'),
                        TextEntry::make('invoice.invoice_number')->label('Invoice')->fontFamily('mono')->placeholder('—'),
                        TextEntry::make('reference')->copyable()->placeholder('—'),
                        TextEntry::make('reference_number')->label('Receipt / internal no.')->placeholder('—'),
                        TextEntry::make('receipt_pdf_path')
                            ->label('Receipt')
                            ->formatStateUsing(fn ($state, $record): string => filled($state) ? $record->receipt_number . ' · Download PDF' : '')
                            ->url(fn ($state, $record): ?string => filled($state) ? route('profile.business.receipt.download', $record) : null, true)
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->placeholder('Not generated'),
                    ]),
            ]);
    }
}
