<?php

namespace App\Filament\Member\Pages;

use App\Models\BusinessPayment;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Services\PaymentSettlementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class MyPayments extends Page
{
    protected string $view = 'filament.member.pages.my-payments';

    protected static ?string $slug = 'my-payments';

    protected static ?string $navigationLabel = 'My Payments';

    protected static ?string $title = 'My Payments (Invoices & Receipts)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 2;

    public string $activeTab = 'invoices';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadProofOfPayment')
                ->label('Upload Proof of Payment')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->form([
                    Select::make('profile_id')
                        ->label('Business')
                        ->options(fn () => BusinessProfile::where('user_id', auth()->id())->pluck('company_name', 'id'))
                        ->required(),
                    Select::make('invoice_id')
                        ->label('Invoice (Optional)')
                        ->options(fn () => Invoice::whereIn('profile_id', $this->getProfileIds())
                            ->whereIn('status', ['Unpaid', 'Partially Paid'])
                            ->pluck('invoice_number', 'id'))
                        ->nullable(),
                    TextInput::make('amount')
                        ->label('Amount Paid (ZMW)')
                        ->numeric()
                        ->minValue(1)
                        ->required(),
                    Select::make('payment_method')
                        ->label('Payment Method')
                        ->options([
                            'Bank Transfer' => 'Bank Transfer',
                            'Airtel Money' => 'Airtel Money',
                            'MTN Mobile Money' => 'MTN Mobile Money',
                            'Cash' => 'Cash at Secretariat',
                        ])
                        ->required(),
                    TextInput::make('reference')
                        ->label('Transaction / Deposit Reference')
                        ->required()
                        ->maxLength(120),
                    DatePicker::make('payment_date')
                        ->label('Payment Date')
                        ->default(now())
                        ->required(),
                    FileUpload::make('proof_of_payment_path')
                        ->label('Proof of Payment (PDF, JPG, PNG)')
                        ->disk(\App\Support\PrivateFiles::disk())
                        ->visibility('private')
                        ->directory('proof-of-payments')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(5120)
                        ->required(),
                ])
                ->action(function (array $data, PaymentSettlementService $settlement): void {
                    $profile = BusinessProfile::where('id', $data['profile_id'])
                        ->where('user_id', auth()->id())
                        ->firstOrFail();

                    $invoice = ! empty($data['invoice_id'])
                        ? Invoice::where('id', $data['invoice_id'])->where('profile_id', $profile->id)->first()
                        : null;

                    $settlement->submitManualPayment(
                        profile: $profile,
                        invoice: $invoice,
                        amount: (float) $data['amount'],
                        paymentMethod: (string) $data['payment_method'],
                        reference: (string) $data['reference'],
                        paymentDate: (string) $data['payment_date'],
                        proofOfPaymentPath: (string) $data['proof_of_payment_path'],
                    );

                    Notification::make()
                        ->title('Proof of payment submitted. The Secretariat will approve it and issue your receipt.')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getProfileIds(): Collection
    {
        return BusinessProfile::where('user_id', auth()->id())->pluck('id');
    }

    public function getBusinesses(): Collection
    {
        return BusinessProfile::where('user_id', auth()->id())
            ->with(['membershipTier', 'subscriptions'])
            ->withExists(['payments as has_pending_payment' => fn ($q) => $q->where('status', 'pending_verification')])
            ->orderBy('company_name')
            ->get();
    }

    public function getInvoices(): Collection
    {
        return Invoice::with('businessProfile')
            ->whereIn('profile_id', $this->getProfileIds())
            ->latest('id')
            ->get();
    }

    public function getPayments(): Collection
    {
        return BusinessPayment::with('profile')
            ->whereIn('profile_id', $this->getProfileIds())
            ->where('status', '!=', 'failed')
            ->latest('payment_date')
            ->latest('id')
            ->get();
    }

    /** Ask Lenco about an online payment that has not been confirmed yet. */
    public function checkLencoPayment(int $paymentId): void
    {
        $payment = BusinessPayment::whereIn('profile_id', $this->getProfileIds())
            ->where('gateway', 'lenco')
            ->findOrFail($paymentId);

        $outcome = app(\App\Services\LencoReconciliationService::class)->confirm($payment);

        \Filament\Notifications\Notification::make()
            ->title($outcome['ok'] ? 'Payment confirmed' : 'Not confirmed yet')
            ->body($outcome['ok'] ? $outcome['message'] : 'Lenco has not confirmed this payment yet. If money left your account, it is confirmed automatically within a few minutes.')
            ->{$outcome['ok'] ? 'success' : 'warning'}()
            ->send();
    }
}
