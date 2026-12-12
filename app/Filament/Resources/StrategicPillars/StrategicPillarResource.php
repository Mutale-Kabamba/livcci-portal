<?php

namespace App\Filament\Resources\StrategicPillars;

use App\Models\StrategicPillar;
use App\Filament\Resources\StrategicPillars\Pages\CreateStrategicPillar;
use App\Filament\Resources\StrategicPillars\Pages\EditStrategicPillar;
use App\Filament\Resources\StrategicPillars\Pages\ListStrategicPillars;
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

class StrategicPillarResource extends Resource
{
    protected static ?string $model = StrategicPillar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Chamber Governance';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Strategic Plan Pillars';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_content');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pillar')
                ->description('Strategic Plan 2027–2030 pillars and the cross-cutting financial sustainability objective.')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->required(),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->helperText('Used in the public URL /strategic-goals/{slug}.'),
                    TextInput::make('objective')->required()->columnSpanFull(),
                    TextInput::make('tagline')->columnSpanFull(),
                    Textarea::make('summary')->rows(4)->columnSpanFull(),
                    TextInput::make('number')->numeric()->helperText('Leave empty for the cross-cutting objective.'),
                    TextInput::make('progress')
                        ->label('Progress (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0),
                    TextInput::make('hero_image')->url()->columnSpanFull(),
                    Toggle::make('is_cross_cutting'),
                    Toggle::make('is_active')->default(true),
                    TextInput::make('sort')->numeric()->default(0),
                ]),
            Section::make('Outcomes, focus areas & indicators')
                ->schema([
                    TagsInput::make('outcomes')->placeholder('Add an expected outcome and press Enter'),
                    Repeater::make('focus_areas')
                        ->schema([
                            TextInput::make('title')->required(),
                            Textarea::make('description')->rows(2),
                        ])
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                    Repeater::make('kpis')
                        ->label('Key performance indicators')
                        ->schema([
                            TextInput::make('label')->required(),
                            TextInput::make('target')->required(),
                        ])
                        ->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('number')->label('#')->placeholder('Cross-cutting'),
                TextColumn::make('title')->searchable()->wrap(),
                TextColumn::make('objective')->limit(50)->wrap(),
                TextColumn::make('progress')->suffix('%')->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([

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
            'index' => ListStrategicPillars::route('/'),
            'create' => CreateStrategicPillar::route('/create'),
            'edit' => EditStrategicPillar::route('/{record}/edit'),
        ];
    }
}
