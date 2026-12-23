<?php

namespace App\Filament\Resources\ChamberEvents\RelationManagers;

use App\Models\ChamberEvent;
use App\Models\EventInterest;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Partner events: the people LivCCI mobilised (they register with the organiser). */
class InterestsRelationManager extends RelationManager
{
    protected static string $relationship = 'interests';

    protected static ?string $title = 'Interested';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedHandRaised;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof ChamberEvent && $ownerRecord->isPartner() && Gate::allows('edit_events');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(['name', 'email', 'organisation'])->weight('semibold')->description(fn (EventInterest $r) => $r->email),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('organisation')->placeholder('—'),
                TextColumn::make('created_at')->label('Signed up')->dateTime('j M Y', ChamberEvent::TZ),
                TextColumn::make('reminded_at')->label('Reminded')->dateTime('j M', ChamberEvent::TZ)->placeholder('—'),
            ])
            ->headerActions([
                Action::make('export')->label('Export CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->action(function () {
                        $event = $this->getOwnerRecord();
                        $rows = $event->interests()->orderBy('name')->get();

                        return response()->streamDownload(function () use ($rows) {
                            $out = fopen('php://output', 'w');
                            fputcsv($out, ['Name', 'Email', 'Phone', 'Organisation', 'Signed up']);
                            foreach ($rows as $r) {
                                fputcsv($out, [$r->name, $r->email, $r->phone, $r->organisation, $r->created_at->format('Y-m-d')]);
                            }
                            fclose($out);
                        }, 'interested-' . $event->slug . '.csv', ['Content-Type' => 'text/csv']);
                    }),
            ])
            ->emptyStateHeading('No sign-ups yet')
            ->emptyStateDescription('People who tap "I\'m going" on the event page appear here.');
    }
}
