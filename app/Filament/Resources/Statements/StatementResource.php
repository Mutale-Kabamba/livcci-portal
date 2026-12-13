<?php

namespace App\Filament\Resources\Statements;

use App\Filament\Resources\Statements\Pages\CreateStatement;
use App\Filament\Resources\Statements\Pages\EditStatement;
use App\Filament\Resources\Statements\Pages\ListStatements;
use App\Models\BoardMember;
use App\Models\BusinessProfile;
use App\Models\Statement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

class StatementResource extends Resource
{
    protected static ?string $model = Statement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Events';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Leader & member statements';

    protected static ?string $modelLabel = 'statement';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_content');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Who is speaking')
                ->columnSpan(['lg' => 2])
                ->columns(2)
                ->schema([
                    ToggleButtons::make('kind')
                        ->options(Statement::KINDS)
                        ->icons([Statement::KIND_LEADER => Heroicon::OutlinedStar, Statement::KIND_MEMBER => Heroicon::OutlinedBuildingStorefront])
                        ->default(Statement::KIND_LEADER)
                        ->inline()
                        ->live()
                        ->required()
                        ->columnSpanFull(),
                    Select::make('board_member_id')
                        ->label('Board member')
                        ->helperText('Pick a board member to fill in their name, title and photo.')
                        ->options(fn () => BoardMember::query()->ordered()->get()->mapWithKeys(fn (BoardMember $m) => [$m->id => "{$m->name} ({$m->position_label})"]))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($member = BoardMember::find($state)) {
                                $set('name', $member->name);
                                $set('role', $member->position_label . ' – LivCCI');
                            }
                        })
                        ->visible(fn (Get $get): bool => $get('kind') === Statement::KIND_LEADER)
                        ->columnSpanFull(),
                    Select::make('business_profile_id')
                        ->label('Member business')
                        ->helperText('Links the statement to the business profile and uses its logo if no photo is added.')
                        ->relationship('business', 'company_name')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                            if ($business = BusinessProfile::find($state)) {
                                $set('organisation', $business->company_name);
                                if (blank($get('name')) && filled($business->owner_director_name)) {
                                    $set('name', $business->owner_director_name);
                                }
                            }
                        })
                        ->visible(fn (Get $get): bool => $get('kind') === Statement::KIND_MEMBER)
                        ->columnSpanFull(),
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('role')
                        ->label('Title / role')
                        ->placeholder(fn (Get $get): string => $get('kind') === Statement::KIND_MEMBER ? 'e.g. Managing Director' : 'e.g. President – LivCCI')
                        ->maxLength(120),
                    TextInput::make('organisation')
                        ->placeholder('e.g. Victoria Falls River Lodge')
                        ->visible(fn (Get $get): bool => $get('kind') === Statement::KIND_MEMBER)
                        ->maxLength(160)
                        ->columnSpanFull(),
                ]),
            Section::make('Display')
                ->columnSpan(['lg' => 1])
                ->schema([
                    FileUpload::make('photo_path')
                        ->label('Photo')
                        ->image()
                        ->imageEditor()
                        ->disk('public')
                        ->directory('statements')
                        ->maxSize(4096)
                        ->helperText('Portrait works best. Optional for board members with a photo, or businesses with a logo.'),
                    TextInput::make('sort')->numeric()->default(0)->helperText('Lower shows first. Leaders always come before members.'),
                    Toggle::make('is_active')->label('Show on home page')->default(true),
                ]),
            Section::make('Statement')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('heading')
                        ->placeholder(fn (Get $get): string => $get('kind') === Statement::KIND_MEMBER ? 'e.g. Why we joined the Chamber' : 'e.g. Welcome from the President')
                        ->maxLength(160),
                    TextInput::make('greeting')->placeholder('e.g. Dear Members and Partners,')->maxLength(160),
                    Textarea::make('message')
                        ->required()
                        ->rows(8)
                        ->maxLength(2000)
                        ->helperText('Leave a blank line between paragraphs. Keep it to two or three short paragraphs.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular()
                    ->defaultImageUrl(fn (Statement $r): ?string => $r->present()['photo']),
                TextColumn::make('name')
                    ->description(fn (Statement $r): ?string => collect([$r->role, $r->organisation])->filter()->implode(' · ') ?: null)
                    ->searchable(['name', 'role', 'organisation']),
                TextColumn::make('kind')->badge()
                    ->formatStateUsing(fn (string $state): string => Statement::KINDS[$state] ?? $state)
                    ->color(fn (string $state): string => $state === Statement::KIND_LEADER ? 'warning' : 'info'),
                TextColumn::make('heading')->placeholder('—')
                    ->description(fn (Statement $r): string => Str::limit($r->message, 70))
                    ->wrap(),
                ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->filters([
                SelectFilter::make('kind')->options(Statement::KINDS),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStatements::route('/'),
            'create' => CreateStatement::route('/create'),
            'edit' => EditStatement::route('/{record}/edit'),
        ];
    }
}
