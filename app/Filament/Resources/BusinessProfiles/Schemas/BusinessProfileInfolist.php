<?php

namespace App\Filament\Resources\BusinessProfiles\Schemas;

use App\Models\BusinessProfile;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BusinessProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user_id')
                    ->numeric(),
                TextEntry::make('company_name'),
                TextEntry::make('slug')
                    ->placeholder('-'),
                TextEntry::make('member_type'),
                TextEntry::make('member_category'),
                TextEntry::make('business_activities')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('membership_type')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('annual_fee')
                    ->numeric(),
                TextEntry::make('total_paid')
                    ->numeric(),
                TextEntry::make('invoice_pdf_path')
                    ->placeholder('-'),
                TextEntry::make('proof_of_payment_path')
                    ->placeholder('-'),
                TextEntry::make('document_paths')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('tpin'),
                TextEntry::make('pacra_reg_no')
                    ->placeholder('-'),
                TextEntry::make('short_description')
                    ->columnSpanFull(),
                TextEntry::make('industry_sector'),
                TextEntry::make('description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('contact_email'),
                TextEntry::make('phone'),
                TextEntry::make('address')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('owner_director_name')
                    ->placeholder('-'),
                TextEntry::make('owner_director_phone')
                    ->placeholder('-'),
                TextEntry::make('contact_person_name')
                    ->placeholder('-'),
                TextEntry::make('contact_person_phone')
                    ->placeholder('-'),
                TextEntry::make('business_reg_number')
                    ->placeholder('-'),
                TextEntry::make('napsa_reg_number')
                    ->placeholder('-'),
                TextEntry::make('wcfcb_number')
                    ->placeholder('-'),
                TextEntry::make('number_of_employees')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('annual_turnover')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('website_url')
                    ->placeholder('-'),
                TextEntry::make('social_links')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('logo_url')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('status'),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('last_payment_date')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('subscription_expiry')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('membership_id')
                    ->placeholder('-'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (BusinessProfile $record): bool => $record->trashed()),
            ]);
    }
}
