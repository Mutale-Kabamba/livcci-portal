<?php

namespace App\Filament\Member\Resources;

use App\Filament\Member\Resources\MyOpportunityResource\Pages\CreateMyOpportunity;
use App\Filament\Member\Resources\MyOpportunityResource\Pages\EditMyOpportunity;
use App\Filament\Member\Resources\MyOpportunityResource\Pages\ListMyOpportunities;
use App\Filament\Resources\Opportunities\Schemas\OpportunityForm;
use App\Models\BusinessProfile;
use App\Models\Opportunity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Members post jobs, internships, scholarships and similar for one of their businesses.
 * Every new or edited post waits for admin approval before it appears on /opportunities.
 */
class MyOpportunityResource extends Resource
{
    protected static ?string $model = Opportunity::class;

    protected static ?string $slug = 'my-opportunities';

    protected static ?string $navigationLabel = 'My Opportunities';

    protected static ?string $modelLabel = 'Opportunity';

    protected static ?string $pluralModelLabel = 'My Opportunities';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('submitted_by', auth()->id());
    }

    /** Posting needs a business to post for. */
    public static function canCreate(): bool
    {
        return BusinessProfile::where('user_id', auth()->id())->exists();
    }

    public static function canEdit(Model $record): bool
    {
        return (int) $record->submitted_by === (int) auth()->id();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return OpportunityForm::configure($schema, forMember: true);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No opportunities yet')
            ->emptyStateDescription('Post a job, internship, scholarship or tender. The Secretariat reviews it before it goes on the public Opportunities page.')
            ->columns([
                TextColumn::make('title')
                    ->weight('semibold')
                    ->description(fn (Opportunity $r): string => $r->organisation)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')
                    ->formatStateUsing(fn (Opportunity $r): string => $r->type_label)
                    ->badge()
                    ->color('info'),
                TextColumn::make('status')
                    ->formatStateUsing(fn (Opportunity $r): string => $r->status_label)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Opportunity::STATUS_APPROVED => 'success',
                        Opportunity::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->description(fn (Opportunity $r): ?string => $r->status === Opportunity::STATUS_REJECTED
                        ? 'Reason: ' . $r->rejection_reason
                        : null)
                    ->wrap(),
                TextColumn::make('deadline')
                    ->label('Closes')
                    ->date('j M Y')
                    ->placeholder('Open'),
            ])
            ->recordActions([
                Action::make('view_public')
                    ->label('View live')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Opportunity $r): bool => $r->isPublished())
                    ->url(fn (Opportunity $r): string => route('opportunities.show', $r->slug), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyOpportunities::route('/'),
            'create' => CreateMyOpportunity::route('/create'),
            'edit' => EditMyOpportunity::route('/{record}/edit'),
        ];
    }
}
