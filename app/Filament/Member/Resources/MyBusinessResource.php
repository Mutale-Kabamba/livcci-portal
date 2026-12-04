<?php

namespace App\Filament\Member\Resources;

use App\Filament\Member\Resources\MyBusinessResource\Pages\EditMyBusiness;
use App\Filament\Member\Resources\MyBusinessResource\Pages\ListMyBusinesses;
use App\Filament\Member\Resources\MyBusinessResource\Pages\ViewMyBusiness;
use App\Models\BusinessProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MyBusinessResource extends Resource
{
    protected static ?string $model = BusinessProfile::class;

    protected static ?string $slug = 'my-businesses';

    protected static ?string $navigationLabel = 'My Businesses';

    protected static ?string $modelLabel = 'Business Profile';

    protected static ?string $pluralModelLabel = 'My Businesses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('company_name')->required()->maxLength(255),
            Select::make('industry_sector')
                ->options([
                    'Tourism & Hospitality' => 'Tourism & Hospitality',
                    'Trade & Commerce' => 'Trade & Commerce',
                    'Financial Services' => 'Financial Services',
                    'Construction & Engineering' => 'Construction & Engineering',
                    'Agriculture & Manufacturing' => 'Agriculture & Manufacturing',
                    'Cooperatives & Social Enterprise' => 'Cooperatives & Social Enterprise',
                    'IT & Creative Media' => 'IT & Creative Media',
                ])
                ->required(),
            TextInput::make('contact_email')->email()->required(),
            TextInput::make('phone')->tel()->required(),
            TextInput::make('website_url')->url()->maxLength(255),
            TextInput::make('owner_director_name')->maxLength(255),
            TextInput::make('owner_director_phone')->tel()->maxLength(50),
            TextInput::make('contact_person_name')->maxLength(255),
            TextInput::make('contact_person_phone')->tel()->maxLength(50),
            Textarea::make('address')->rows(2)->maxLength(500)->columnSpanFull(),
            Textarea::make('short_description')->required()->rows(3)->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('company_name')->label('Company Name'),
            TextEntry::make('status')
                ->badge()
                ->color(fn (?string $state): string => match ($state) {
                    'approved' => 'success',
                    'pending' => 'warning',
                    'suspended', 'deactivated' => 'danger',
                    default => 'gray',
                }),
            TextEntry::make('member_type')->label('Membership Type')->badge(),
            TextEntry::make('member_category')->label('Category'),
            TextEntry::make('industry_sector')->label('Sector'),
            TextEntry::make('tpin')->label('TPIN'),
            TextEntry::make('pacra_reg_no')->label('PACRA Reg No.'),
            TextEntry::make('contact_email')->label('Email'),
            TextEntry::make('phone')->label('Phone'),
            TextEntry::make('website_url')->label('Website'),
            TextEntry::make('annual_fee')->label('Annual Fee')->money('ZMW'),
            TextEntry::make('total_paid')->label('Total Paid')->money('ZMW'),
            TextEntry::make('subscription_expiry')->label('Subscription Expiry')->date(),
            TextEntry::make('address')->label('Address')->columnSpanFull(),
            TextEntry::make('short_description')->label('Description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 2,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('company_name')
                            ->label('Business')
                            ->searchable()
                            ->sortable()
                            ->weight('bold')
                            ->size('md'),
                        TextColumn::make('status')
                            ->badge()
                            ->grow(false)
                            ->color(fn (?string $state): string => match ($state) {
                                'approved' => 'success',
                                'pending' => 'warning',
                                'suspended', 'deactivated' => 'danger',
                                default => 'gray',
                            }),
                    ]),
                    Split::make([
                        TextColumn::make('industry_sector')
                            ->color('primary')
                            ->size('xs')
                            ->searchable(),
                        TextColumn::make('member_type')
                            ->badge()
                            ->color('info')
                            ->grow(false),
                    ]),
                    TextColumn::make('short_description')
                        ->limit(110)
                        ->color('gray')
                        ->size('xs'),
                    Split::make([
                        TextColumn::make('annual_fee')
                            ->money('ZMW')
                            ->prefix('Fee: ')
                            ->size('xs')
                            ->weight('semibold'),
                        TextColumn::make('subscription_expiry')
                            ->date()
                            ->prefix('Expires: ')
                            ->size('xs')
                            ->color('gray'),
                    ]),
                ])->space(2),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->url(fn (BusinessProfile $record): string => route('profile.business.invoice.download', $record))
                    ->openUrlInNewTab(),
                Action::make('certificate')
                    ->label('Certificate')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('success')
                    ->visible(fn (BusinessProfile $record): bool => strtolower((string) $record->status) === 'approved')
                    ->url(fn (BusinessProfile $record): string => route('profile.business.certificate.download', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyBusinesses::route('/'),
            'view' => ViewMyBusiness::route('/{record}'),
            'edit' => EditMyBusiness::route('/{record}/edit'),
        ];
    }
}
