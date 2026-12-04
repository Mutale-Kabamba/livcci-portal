<?php

namespace App\Filament\Resources\BusinessPayments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BusinessPaymentForm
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
                TextInput::make('payment_method')
                    ->required(),
                TextInput::make('reference')
                    ->default(null),
                TextInput::make('receipt_pdf_path')
                    ->default(null),
                TextInput::make('reference_number')
                    ->default(null),
                DatePicker::make('payment_date')
                    ->required(),
            ]);
    }
}
