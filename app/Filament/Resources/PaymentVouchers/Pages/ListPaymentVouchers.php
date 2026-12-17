<?php

namespace App\Filament\Resources\PaymentVouchers\Pages;

use App\Filament\Resources\PaymentVouchers\PaymentVoucherResource;
use App\Models\BoardMember;
use App\Models\FinanceAuditLog;
use App\Models\PaymentVoucher;
use App\Models\Setting;
use App\Services\Finance\PaymentVoucherService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListPaymentVouchers extends ListRecords
{
    protected static string $resource = PaymentVoucherResource::class;

    public function getTabs(): array
    {
        $count = fn (string $status) => PaymentVoucher::where('status', $status)->count() ?: null;

        return [
            'all' => Tab::make('All'),
            'draft' => Tab::make('Drafts')->badge($count(PaymentVoucher::DRAFT))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentVoucher::DRAFT)),
            'approved' => Tab::make('To pay')->badge($count(PaymentVoucher::APPROVED))->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentVoucher::APPROVED)),
            'paid' => Tab::make('Payment register')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [PaymentVoucher::PAID, PaymentVoucher::VOID])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New voucher'),
            Action::make('controls')
                ->label('Signatories & limits')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->modalDescription('Payments are released under two signatures from this list (Constitution). Payments above the limit need a Board resolution.')
                ->fillForm(fn () => [
                    'signatories' => BoardMember::where('is_bank_signatory', true)->pluck('id')->all(),
                    'limit' => PaymentVoucherService::approvalLimit(),
                ])
                ->schema([
                    CheckboxList::make('signatories')->label('Authorised bank signatories')
                        ->options(fn () => BoardMember::where('is_active', true)->orderBy('sort')->get()
                            ->mapWithKeys(fn ($m) => [$m->id => $m->name . ' (' . $m->position_label . ')']))
                        ->columns(2),
                    TextInput::make('limit')->label('Board approval needed above (ZMW)')->numeric()->minValue(0)->required(),
                ])
                ->action(function (array $data) {
                    BoardMember::query()->update(['is_bank_signatory' => false]);
                    BoardMember::whereIn('id', $data['signatories'] ?? [])->update(['is_bank_signatory' => true]);
                    Setting::put(PaymentVoucherService::LIMIT_SETTING, (float) $data['limit']);
                    FinanceAuditLog::record('controls.updated', 'Signatories: ' . (BoardMember::whereIn('id', $data['signatories'] ?? [])->pluck('name')->implode(', ') ?: 'none')
                        . '; Board approval above ZMW ' . number_format((float) $data['limit'], 2));
                    Notification::make()->success()->title('Saved')->send();
                }),
        ];
    }
}
