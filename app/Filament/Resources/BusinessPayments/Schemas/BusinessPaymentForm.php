<?php

namespace App\Filament\Resources\BusinessPayments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BusinessPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payment')
                    ->description('Record money received by bank, mobile money, cash or cheque. Online (Lenco) payments are recorded automatically.')
                    ->icon(Heroicon::OutlinedBanknotes)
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
                        TextInput::make('amount')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('ZMW')
                            ->required(),
                        DatePicker::make('payment_date')
                            ->label('Payment date')
                            ->native(false)
                            ->default(now())
                            ->required(),
                        Select::make('payment_method')
                            ->label('Method')
                            ->options([
                                'Bank Transfer' => 'Bank transfer',
                                'Mobile Money' => 'Mobile money',
                                'Cash' => 'Cash',
                                'Cheque' => 'Cheque',
                            ])
                            ->native(false)
                            ->required(),
                        TextInput::make('reference')
                            ->label('Reference')
                            ->placeholder('Bank or mobile money reference'),
                        TextInput::make('reference_number')
                            ->label('Receipt / internal no.')
                            ->placeholder('Optional'),
                        Toggle::make('approve_now')
                            ->label('Approve now and issue the receipt')
                            ->helperText('Turn off to approve later from the payments list.')
                            ->default(true)
                            ->dehydrated()
                            ->visibleOn('create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
