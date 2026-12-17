<?php

namespace App\Filament\Resources\FinanceAuditLogs;

use App\Filament\Resources\FinanceAuditLogs\Pages\ListFinanceAuditLogs;
use App\Models\FinanceAuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Read-only trail of finance actions. */
class FinanceAuditLogResource extends Resource
{
    protected static ?string $model = FinanceAuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 19;

    protected static ?string $navigationLabel = 'Audit trail';

    protected static ?string $modelLabel = 'audit entry';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage_finance');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Who')->placeholder('System'),
                TextColumn::make('action')->badge()
                    ->color(fn ($state) => str_ends_with((string) $state, 'failed') ? 'danger' : 'gray'),
                TextColumn::make('summary')->wrap()->searchable(),
            ])
            ->filters([
                SelectFilter::make('action')->options(fn () => FinanceAuditLog::distinct()->orderBy('action')->pluck('action', 'action')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinanceAuditLogs::route('/'),
        ];
    }
}
