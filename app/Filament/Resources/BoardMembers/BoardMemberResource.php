<?php

namespace App\Filament\Resources\BoardMembers;

use App\Models\BoardMember;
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
                    KeyValue::make('contact')
                        ->keyLabel('Channel (phone, whatsapp, facebook, linkedin)')
                        ->valueLabel('Value'),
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
