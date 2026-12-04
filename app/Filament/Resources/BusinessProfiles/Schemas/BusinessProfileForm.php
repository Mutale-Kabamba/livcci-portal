<?php

namespace App\Filament\Resources\BusinessProfiles\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BusinessProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                TextInput::make('company_name')
                    ->required(),
                TextInput::make('slug')
                    ->default(null),
                TextInput::make('member_type')
                    ->required(),
                TextInput::make('member_category')
                    ->required(),
                Textarea::make('business_activities')
                    ->default(null)
                    ->columnSpanFull(),
                Select::make('membership_type')
                    ->options([
            'Corporate' => 'Corporate',
            'Ordinary' => 'Ordinary',
            'Associate' => 'Associate',
            'Cooperative' => 'Cooperative',
        ])
                    ->default(null),
                TextInput::make('annual_fee')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('total_paid')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('invoice_pdf_path')
                    ->default(null),
                TextInput::make('proof_of_payment_path')
                    ->default(null),
                Textarea::make('document_paths')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('tpin')
                    ->required(),
                TextInput::make('pacra_reg_no')
                    ->default(null),
                Textarea::make('short_description')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('industry_sector')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('contact_email')
                    ->email()
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                Textarea::make('address')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('owner_director_name')
                    ->default(null),
                TextInput::make('owner_director_phone')
                    ->tel()
                    ->default(null),
                TextInput::make('contact_person_name')
                    ->default(null),
                TextInput::make('contact_person_phone')
                    ->tel()
                    ->default(null),
                TextInput::make('business_reg_number')
                    ->default(null),
                TextInput::make('napsa_reg_number')
                    ->default(null),
                TextInput::make('wcfcb_number')
                    ->default(null),
                TextInput::make('number_of_employees')
                    ->numeric()
                    ->default(null),
                TextInput::make('annual_turnover')
                    ->numeric()
                    ->default(null),
                TextInput::make('website_url')
                    ->url()
                    ->default(null),
                Textarea::make('social_links')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('logo_url')
                    ->url()
                    ->default(null),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                Toggle::make('is_active')
                    ->required(),
                DatePicker::make('last_payment_date'),
                DatePicker::make('subscription_expiry'),
                TextInput::make('membership_id')
                    ->default(null),
            ]);
    }
}
