<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class InvoiceForm
{
    public const STATUSES = [
        'Unpaid' => 'Unpaid',
        'Pending Verification' => 'Pending verification',
        'Partially Paid' => 'Partially paid',
        'Paid' => 'Paid',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice details')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('profile_id')
                            ->label('Business')
                            ->relationship('profile', 'company_name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('invoice_number')
                            ->label('Invoice number')
                            ->default(fn (): string => app(\App\Services\InvoiceService::class)->nextInvoiceNumber())
                            ->unique(ignoreRecord: true)
                            ->required(),
                        TextInput::make('amount')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('ZMW')
                            ->required(),
                        // Status follows the payments (online, approved proof of payment, or manual entry).
                        // Editing it by hand would show "paid" with no payment behind it.
                        Select::make('status')
                            ->options(self::STATUSES)
                            ->default('Unpaid')
                            ->native(false)
                            ->disabled()
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Updated automatically when payments are approved. To mark it paid, record the payment under Business Payments.'),
                        DatePicker::make('due_date')
                            ->label('Due date')
                            ->native(false)
                            ->default(now()->addDays(30))
                            ->required(),
                    ]),
            ]);
    }
}
