<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('invoice_number')->label('Invoice')->weight('bold')->fontFamily('mono')->copyable(),
                        TextEntry::make('amount')->money('ZMW')->size('lg')->weight('bold'),
                        TextEntry::make('status')->badge()->color(fn (?string $state): string => match ($state) {
                            'Paid' => 'success', 'Partially Paid' => 'info', 'Pending Verification' => 'warning', default => 'danger',
                        }),
                        TextEntry::make('profile.company_name')->label('Business')->icon(Heroicon::OutlinedBuildingOffice2),
                        TextEntry::make('due_date')->label('Due')->date('j M Y'),
                        TextEntry::make('created_at')->label('Issued')->date('j M Y'),
                    ]),
            ]);
    }
}
