<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Events';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Contact messages';

    protected static ?string $recordTitleAttribute = 'subject';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::unread()->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Unread';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('name'),
            TextEntry::make('subject_label')->label('Topic')->badge(),
            TextEntry::make('email')->url(fn (ContactMessage $r): string => 'mailto:' . $r->email)->color('primary'),
            TextEntry::make('phone')->placeholder('Not given'),
            TextEntry::make('created_at')->label('Received')->dateTime('j M Y, H:i'),
            TextEntry::make('read_at')->label('Read')->dateTime('j M Y, H:i')->placeholder('Unread'),
            TextEntry::make('message')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (ContactMessage $r): ?string => $r->read_at ? null : 'font-semibold')
            ->columns([
                IconColumn::make('read_at')
                    ->label('')
                    ->state(fn (ContactMessage $r): bool => $r->read_at === null)
                    ->boolean()
                    ->trueIcon(Heroicon::Envelope)
                    ->falseIcon(Heroicon::OutlinedEnvelopeOpen)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->tooltip(fn (ContactMessage $r): string => $r->read_at ? 'Read' : 'Unread'),
                TextColumn::make('name')
                    ->description(fn (ContactMessage $r): string => $r->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('subject')
                    ->label('Topic')
                    ->formatStateUsing(fn (ContactMessage $r): string => $r->subject_label)
                    ->badge()
                    ->color('info'),
                TextColumn::make('message')->limit(70)->wrap()->searchable(),
                TextColumn::make('created_at')->label('Received')->since()->sortable()
                    ->tooltip(fn (ContactMessage $r): string => $r->created_at->format('j M Y, H:i')),
            ])
            ->filters([
                TernaryFilter::make('unread')
                    ->label('Status')
                    ->trueLabel('Unread')
                    ->falseLabel('Read')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNull('read_at'),
                        false: fn (Builder $q) => $q->whereNotNull('read_at'),
                    ),
                SelectFilter::make('subject')->label('Topic')->options(ContactMessage::SUBJECTS),
            ])
            ->recordActions([
                ViewAction::make()
                    ->mutateRecordDataUsing(function (array $data, ContactMessage $record): array {
                        if (! $record->read_at) {
                            $record->update(['read_at' => now()]);
                        }

                        return $data;
                    }),
                Action::make('reply')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->url(fn (ContactMessage $r): string => 'mailto:' . $r->email . '?subject=' . rawurlencode('Re: ' . $r->subject_label . ' inquiry'))
                    ->openUrlInNewTab(),
                Action::make('toggleRead')
                    ->label(fn (ContactMessage $r): string => $r->read_at ? 'Mark unread' : 'Mark read')
                    ->icon(fn (ContactMessage $r) => $r->read_at ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedEnvelopeOpen)
                    ->color('gray')
                    ->action(fn (ContactMessage $r) => $r->update(['read_at' => $r->read_at ? null : now()])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
        ];
    }
}
