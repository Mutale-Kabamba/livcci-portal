<?php

namespace App\Filament\Resources\ChamberEvents\RelationManagers;

use App\Models\ChamberEvent;
use App\Models\EventStaff;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;

/** Delegation: who runs this event, who takes money at the desk, who scans at the door. */
class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'staff';

    protected static ?string $title = 'Event team';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedIdentification;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof ChamberEvent && $ownerRecord->isChamber() && Gate::allows('manage_event', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Person')
                ->helperText('Staff need an admin account. Give people who only help at events the "Event Staff" role.')
                ->options(fn () => User::where('is_admin', true)->orderBy('name')->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])->all())
                ->searchable()
                ->required()
                ->unique(EventStaff::class, 'user_id', ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('chamber_event_id', $this->getOwnerRecord()->id)),
            Select::make('role')
                ->options(EventStaff::ROLES)
                ->default(EventStaff::CHECK_IN)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->columns([
                TextColumn::make('user.name')->label('Person')->description(fn (EventStaff $r) => $r->user?->email),
                TextColumn::make('role')->badge()->formatStateUsing(fn (string $state) => EventStaff::ROLES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        EventStaff::MANAGER => 'primary',
                        EventStaff::FRONT_DESK => 'success',
                        default => 'gray',
                    }),
            ])
            ->headerActions([CreateAction::make()->label('Add team member')])
            ->recordActions([EditAction::make(), DeleteAction::make()->label('Remove')])
            ->emptyStateHeading('No one assigned yet')
            ->emptyStateDescription('Events managers and super admins can run every event. Add people here to let them work on this event only.');
    }
}
