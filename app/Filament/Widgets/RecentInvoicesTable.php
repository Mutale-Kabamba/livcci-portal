<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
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
            )
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25])
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice')
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('businessProfile.company_name')
                    ->label('Business')
                    ->searchable()
                    ->limit(35),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->money('ZMW')
                    ->alignEnd(),
                TextColumn::make('due_date')
                    ->label('Due')
                    ->date('M j, Y')
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match (strtolower((string) $state)) {
                        'paid' => 'success',
                        'unpaid' => 'warning',
                        default => 'gray',
                    }),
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
