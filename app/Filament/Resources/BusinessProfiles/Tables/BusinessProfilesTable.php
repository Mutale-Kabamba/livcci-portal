<?php

namespace App\Filament\Resources\BusinessProfiles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BusinessProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('company_name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('member_type')
                    ->searchable(),
                TextColumn::make('member_category')
                    ->searchable(),
                TextColumn::make('membership_type')
                    ->badge(),
                TextColumn::make('annual_fee')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_paid')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('invoice_pdf_path')
                    ->searchable(),
                TextColumn::make('proof_of_payment_path')
                    ->searchable(),
                TextColumn::make('tpin')
                    ->searchable(),
                TextColumn::make('pacra_reg_no')
                    ->searchable(),
                TextColumn::make('industry_sector')
                    ->searchable(),
                TextColumn::make('contact_email')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('owner_director_name')
                    ->searchable(),
                TextColumn::make('owner_director_phone')
                    ->searchable(),
                TextColumn::make('contact_person_name')
                    ->searchable(),
                TextColumn::make('contact_person_phone')
                    ->searchable(),
                TextColumn::make('business_reg_number')
                    ->searchable(),
                TextColumn::make('napsa_reg_number')
                    ->searchable(),
                TextColumn::make('wcfcb_number')
                    ->searchable(),
                TextColumn::make('number_of_employees')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('annual_turnover')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('website_url')
                    ->searchable(),
                TextColumn::make('logo_url')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('last_payment_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('subscription_expiry')
                    ->date()
                    ->sortable(),
                TextColumn::make('membership_id')
                    ->searchable(),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
