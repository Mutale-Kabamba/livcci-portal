<?php

namespace App\Filament\JobModule;

use App\Support\OpportunityImages;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use Thinker\JobModule\Filament\Resources\JobListings\JobListingResource as BaseResource;
use Thinker\JobModule\Models\JobListing;

/** The package's listing resource plus a cover picture shown on the public Opportunities pages. */
class JobListingResource extends BaseResource
{
    public static function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);
        $components = $schema->getComponents(withHidden: true);

        // Put the picture right after the first ("Listing") section.
        array_splice($components, 1, 0, [
            Section::make('Cover picture')
                ->description('Shown on the opportunity card and page. Leave empty to use a standard photo for the opportunity type.')
                ->schema([
                    FileUpload::make('image_path')
                        ->hiddenLabel()
                        ->image()
                        ->disk(OpportunityImages::DISK)
                        ->directory('opportunities')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:9', '4:3'])
                        ->maxSize(4096)
                        ->helperText('JPG, PNG or WebP, up to 4 MB. A landscape picture works best.'),
                ]),
        ]);

        return $schema->components($components);
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        return $table->columns([
            ImageColumn::make('cover')
                ->label('')
                ->state(fn (JobListing $record): string => OpportunityImages::url($record))
                ->width(64)
                ->height(40)
                ->extraImgAttributes(['class' => 'rounded-md object-cover']),
            ...$table->getColumns(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobListings::route('/'),
            'create' => Pages\CreateJobListing::route('/create'),
            'edit' => Pages\EditJobListing::route('/{record}/edit'),
        ];
    }
}
