<?php

namespace App\Filament\Resources\FinanceAuditLogs\Pages;

use App\Filament\Resources\FinanceAuditLogs\FinanceAuditLogResource;
use Filament\Resources\Pages\ListRecords;

class ListFinanceAuditLogs extends ListRecords
{
    protected static string $resource = FinanceAuditLogResource::class;
}
