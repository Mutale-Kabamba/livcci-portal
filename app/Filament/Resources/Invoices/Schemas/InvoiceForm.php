<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('profile_id')
                    ->required()
                    ->numeric(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                Select::make('status')
                    ->options(['Unpaid' => 'Unpaid', 'Paid' => 'Paid'])
                    ->default('Unpaid')
                    ->required(),
                TextInput::make('invoice_number')
                    ->required(),
                DatePicker::make('due_date')
                    ->required(),
            ]);
    }
}
