<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentInvoicesTable extends TableWidget
{
    protected static ?string $heading = 'Recent Invoices';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Invoice::query()
                    ->with('businessProfile')
                    ->latest('id')
                    ->limit(10)
            )
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('invoice_number')
                            ->searchable()
                            ->weight('bold')
                            ->size('md'),
                        TextColumn::make('status')
                            ->badge()
                            ->grow(false)
                            ->color(fn (?string $state): string => match (strtolower((string) $state)) {
                                'paid' => 'success',
                                'unpaid' => 'warning',
                                default => 'gray',
                            }),
                    ]),
                    TextColumn::make('businessProfile.company_name')
                        ->color('primary')
                        ->size('xs')
                        ->searchable(),
                    Split::make([
                        TextColumn::make('amount')
                            ->money('ZMW')
                            ->weight('bold')
                            ->size('sm'),
                        TextColumn::make('due_date')
                            ->date()
                            ->prefix('Due ')
                            ->size('xs')
                            ->color('gray'),
                    ]),
                ])->space(2),
            ])
            ->recordActions([
                Action::make('markPaid')
                    ->label('Mark Paid')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => strtolower((string) $record->status) !== 'paid')
                    ->requiresConfirmation()
                    ->action(function (Invoice $record, PaymentSettlementService $settlement): void {
                        $settlement->settleInvoiceDirectly($record, auth()->id());

                        Notification::make()
                            ->title("Invoice {$record->invoice_number} settled, receipt PDF generated, and membership updated.")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
