<?php

namespace App\Filament\Resources\PortalDocuments;

use App\Filament\Resources\PortalDocuments\Pages\CreatePortalDocument;
use App\Filament\Resources\PortalDocuments\Pages\EditPortalDocument;
use App\Filament\Resources\PortalDocuments\Pages\ListPortalDocuments;
use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Models\PortalDocument;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class PortalDocumentResource extends Resource
{
    protected static ?string $model = PortalDocument::class;

    protected static ?string $slug = 'documents';

    protected static ?string $navigationLabel = 'Documents';

    protected static ?string $modelLabel = 'Document';

    protected static ?string $pluralModelLabel = 'Documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Events';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            Select::make('scope')
                ->label('Document Group')
                ->options([
                    'member' => 'Member Document',
                    'chamber' => 'Chamber Document',
                ])
                ->default('chamber')
                ->required()
                ->live(),

            Select::make('category')
                ->options(fn (Get $get): array => $get('scope') === 'member'
                    ? PortalDocument::MEMBER_CATEGORIES
                    : PortalDocument::CHAMBER_CATEGORIES)
                ->required(),

            Select::make('business_profile_id')
                ->label('Member Business')
                ->options(fn () => BusinessProfile::orderBy('company_name')->pluck('company_name', 'id'))
                ->searchable()
                ->visible(fn (Get $get): bool => $get('scope') === 'member')
                ->required(fn (Get $get): bool => $get('scope') === 'member'),

            DatePicker::make('document_date')
                ->label('Document Date')
                ->default(now()),

            FileUpload::make('file_path')
                ->label('Document File')
                ->disk('public')
                ->directory('portal-documents')
                ->acceptedFileTypes([
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg',
                    'image/png',
                ])
                ->maxSize(10240)
                ->required()
                ->columnSpanFull(),

            Textarea::make('description')
                ->rows(3)
                ->columnSpanFull(),

            Toggle::make('is_public')
                ->label('Visible to Members')
                ->default(true),

            Toggle::make('show_on_website')
                ->label('Show on public website')
                ->helperText('Lists this document on the public Publications page, where anyone can download it. Switch off for minutes or anything members-only.')
                ->default(true)
                ->visible(fn (Get $get): bool => $get('scope') === 'chamber'),

            Select::make('eligible_tier_ids')
                ->label('Restrict to membership tiers')
                ->multiple()
                ->options(fn () => MembershipTier::active()->pluck('name', 'id')->all())
                ->helperText('Leave empty for all members. Tier-restricted documents are hidden from the public Publications page.')
                ->visible(fn (Get $get): bool => $get('scope') === 'chamber')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('scope')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === 'member' ? 'Member Doc' : 'Chamber Doc')
                            ->color(fn (string $state): string => $state === 'member' ? 'info' : 'primary')
                            ->grow(false),
                        TextColumn::make('category')
                            ->badge()
                            ->color('gray')
                            ->grow(false),
                    ]),
                    TextColumn::make('title')
                        ->searchable()
                        ->weight('bold')
                        ->size('md')
                        ->wrap(),
                    TextColumn::make('businessProfile.company_name')
                        ->color('primary')
                        ->size('xs')
                        ->placeholder('All Chamber Members'),
                    TextColumn::make('description')
                        ->limit(90)
                        ->size('xs')
                        ->color('gray'),
                    TextColumn::make('document_date')
                        ->date()
                        ->size('xs')
                        ->color('gray'),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('scope')
                    ->label('Document Group')
                    ->options([
                        'member' => 'All Member Documents',
                        'chamber' => 'All Chamber Documents',
                    ]),
                SelectFilter::make('category')
                    ->options(array_merge(
                        PortalDocument::MEMBER_CATEGORIES,
                        PortalDocument::CHAMBER_CATEGORIES,
                    )),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->button()
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->url(fn (PortalDocument $record): string => \App\Support\PublicFile::url($record->file_path))
                    ->openUrlInNewTab(),
                EditAction::make()->button()->color('gray'),
                DeleteAction::make()->button()->color('danger'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalDocuments::route('/'),
            'create' => CreatePortalDocument::route('/create'),
            'edit' => EditPortalDocument::route('/{record}/edit'),
        ];
    }
}
