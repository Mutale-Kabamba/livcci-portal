<?php

namespace App\Filament\Resources\SalesInvoices\Pages;

use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Models\SalesInvoice;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSalesInvoices extends ListRecords
{
    protected static string $resource = SalesInvoiceResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'unpaid' => Tab::make('Unpaid')
                ->badge(SalesInvoice::whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])),
            'overdue' => Tab::make('Overdue')->badgeColor('danger')
                ->badge(SalesInvoice::whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])->whereDate('due_date', '<', now())->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [SalesInvoice::ISSUED, SalesInvoice::PART_PAID])->whereDate('due_date', '<', now())),
            'draft' => Tab::make('Drafts')->modifyQueryUsing(fn (Builder $query) => $query->where('status', SalesInvoice::DRAFT)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New invoice')];
    }
}
