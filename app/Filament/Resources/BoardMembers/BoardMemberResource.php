<?php

namespace App\Filament\Resources\BoardMembers;

use App\Models\BoardMember;
use App\Support\SocialPlatforms;
use Filament\Schemas\Components\Utilities\Get;
use App\Filament\Resources\BoardMembers\Pages\CreateBoardMember;
use App\Filament\Resources\BoardMembers\Pages\EditBoardMember;
use App\Filament\Resources\BoardMembers\Pages\ListBoardMembers;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class BoardMemberResource extends Resource
{
    protected static ?string $model = BoardMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Governance';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Board & Leadership';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_content');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Board member')
                ->description('Board composition per Constitution 10.1: President, two Vice Presidents, Immediate Past President, Treasurer, Council Secretary and four Members at Large; plus three Trustees.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required(),
                    Select::make('position')
                        ->options(BoardMember::positionOptions())
                        ->required(),
                    TextInput::make('portfolio')->helperText('Optional, e.g. Marketing, Membership.'),
                    Select::make('gender')->options(['male' => 'Male', 'female' => 'Female']),
                    DatePicker::make('term_start'),
                    DatePicker::make('term_end')->helperText('Elected officers serve two-year terms (8.2).'),
                    FileUpload::make('photo_url')
                        ->label('Photo')
                        ->image()
                        ->disk('public')
                        ->directory('board'),
                    Repeater::make('contact')
                        ->label('Social & contact links')
                        ->helperText('Shown as icons on the member\'s card on the Leadership page. Pick a platform, then paste the link.')
                        ->columnSpanFull()
                        ->columns(['default' => 1, 'md' => 5])
                        ->defaultItems(0)
                        ->addActionLabel('Add link')
                        ->reorderable()
                        ->maxItems(count(SocialPlatforms::ALL))
                        ->itemLabel(fn (array $state): ?string => SocialPlatforms::ALL[$state['platform'] ?? '']['label'] ?? null)
                        ->schema([
                            Select::make('platform')
                                ->options(SocialPlatforms::options())
                                ->allowHtml()
                                ->native(false)
                                ->required()
                                ->live()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->columnSpan(['md' => 2]),
                            TextInput::make('value')
                                ->label(fn (Get $get): string => match (SocialPlatforms::ALL[$get('platform')]['type'] ?? 'url') {
                                    'email' => 'Email address',
                                    'phone' => 'Phone number',
                                    default => 'Link',
                                })
                                ->placeholder(fn (Get $get): ?string => SocialPlatforms::ALL[$get('platform')]['placeholder'] ?? null)
                                ->email(fn (Get $get): bool => (SocialPlatforms::ALL[$get('platform')]['type'] ?? null) === 'email')
                                ->url(fn (Get $get): bool => (SocialPlatforms::ALL[$get('platform')]['type'] ?? 'url') === 'url')
                                ->tel(fn (Get $get): bool => (SocialPlatforms::ALL[$get('platform')]['type'] ?? null) === 'phone')
                                ->required()
                                ->columnSpan(['md' => 3]),
                        ]),
                    Textarea::make('bio')
                        ->label('Biography')
                        ->rows(8)
                        ->columnSpanFull()
                        ->helperText('Shown on the public Leadership page. The first lines appear on the card; "Read more" shows it all. Leave a blank line between paragraphs.'),
                    TextInput::make('sort')->numeric()->default(0),
                    Toggle::make('is_active')->label('Currently serving')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->ordered())
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('position')
                    ->badge()
                    ->formatStateUsing(fn (BoardMember $record) => $record->position_label),
                TextColumn::make('portfolio'),
                TextColumn::make('term_end')
                    ->date()
                    ->sortable()
                    ->color(fn (BoardMember $record) => $record->term_end?->isPast() ? 'danger' : null)
                    ->description(fn (BoardMember $record) => $record->term_end?->isPast() ? 'Term expired' : null),
                IconColumn::make('is_active')->boolean()->label('Serving'),
            ])
            ->filters([
                SelectFilter::make('position')->options(BoardMember::positionOptions()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoardMembers::route('/'),
            'create' => CreateBoardMember::route('/create'),
            'edit' => EditBoardMember::route('/{record}/edit'),
        ];
    }
}
