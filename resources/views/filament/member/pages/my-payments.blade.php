<x-filament-panels::page>
    @php
        $invoices = $this->getInvoices();
        $payments = $this->getPayments();
        $businesses = $this->getBusinesses();
        $balanceTotal = (float) $businesses->sum(fn ($b) => $b->balance);
        $paidTotal = (float) $payments->where('status', 'verified')->sum('amount');
        $awaiting = $payments->where('status', 'pending_verification');
        $stateColor = fn (string $s) => match ($s) {
            \App\Models\BusinessProfile::PAYMENT_PAID => 'success',
            \App\Models\BusinessProfile::PAYMENT_PARTIAL => 'info',
            \App\Models\BusinessProfile::PAYMENT_AWAITING => 'warning',
            default => 'danger',
        };
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.1rem;">
        <!-- Totals -->
        <div class="liv-grid-3">
            <div class="liv-card liv-card-accent-gold" style="padding: 1rem 1.25rem; gap: 0.25rem;">
                <div class="liv-inline-stat-label">Balance due</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: {{ $balanceTotal > 0 ? '#d97706' : '#059669' }}; font-variant-numeric: tabular-nums;">
                    ZMW {{ number_format($balanceTotal, 2) }}
                </div>
            </div>
            <div class="liv-card liv-card-accent" style="padding: 1rem 1.25rem; gap: 0.25rem;">
                <div class="liv-inline-stat-label">Paid (approved)</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums;">
                    ZMW {{ number_format($paidTotal, 2) }}
                </div>
            </div>
            <div class="liv-card liv-card-accent-navy" style="padding: 1rem 1.25rem; gap: 0.25rem;">
                <div class="liv-inline-stat-label">Awaiting approval</div>
                <div style="font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums;">
                    ZMW {{ number_format((float) $awaiting->sum('amount'), 2) }}
                    <span style="font-size: 0.8rem; font-weight: 600; color: #64748b;">· {{ $awaiting->count() }} {{ \Illuminate\Support\Str::plural('payment', $awaiting->count()) }}</span>
                </div>
            </div>
        </div>

        <!-- Per-business account summary -->
        @if ($businesses->isNotEmpty())
            <div class="liv-grid-2">
                @foreach ($businesses as $biz)
                    @php $state = $biz->paymentApprovalState(); @endphp
                    <div class="liv-card" style="gap: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem;">
                            <div>
                                <div style="font-weight: 800; font-size: 0.95rem;">{{ $biz->company_name }}</div>
                                <div style="font-size: 0.75rem; color: #64748b;">{{ $biz->membershipTier?->name ?? $biz->member_category }} · ZMW {{ number_format((float) $biz->annual_fee, 2) }} per year</div>
                            </div>
                            <x-filament::badge :color="$biz->isListed() ? 'success' : 'gray'">{{ $biz->isListed() ? 'Listed' : 'Not listed' }}</x-filament::badge>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                            <x-filament::badge :color="$biz->isEntityApproved() ? 'success' : ($biz->verification_status === 'changes_requested' ? 'danger' : 'warning')">
                                Details: {{ $biz->verification_label }}
                            </x-filament::badge>
                            <x-filament::badge :color="$stateColor($state)">Payment: {{ $biz->payment_state_label }}</x-filament::badge>
                        </div>
                        <div class="liv-inline-stats" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                            <div>
                                <div class="liv-inline-stat-label">Paid</div>
                                <div class="liv-inline-stat-val" style="color: #059669;">ZMW {{ number_format((float) $biz->total_paid, 2) }}</div>
                            </div>
                            <div>
                                <div class="liv-inline-stat-label">Balance</div>
                                <div class="liv-inline-stat-val" style="color: {{ $biz->balance > 0 ? '#dc2626' : '#059669' }};">ZMW {{ number_format($biz->balance, 2) }}</div>
                            </div>
                            <div>
                                <div class="liv-inline-stat-label">Balance due by</div>
                                <div class="liv-inline-stat-val" style="color: {{ $biz->balance_due_date?->isPast() ? '#dc2626' : 'inherit' }};">
                                    {{ $biz->balance_due_date?->format('d M Y') ?? 'Nothing due' }}{{ $biz->balance_due_date?->isPast() ? ' · overdue' : '' }}
                                </div>
                            </div>
                            <div>
                                <div class="liv-inline-stat-label">Next renewal</div>
                                <div class="liv-inline-stat-val">{{ $biz->renewal_date?->format('d M Y') ?? '—' }}</div>
                            </div>
                        </div>
                        @if (! $biz->isListed())
                            <div class="liv-alert-warning">{{ implode(' · ', $biz->listingBlockers()) }}</div>
                        @endif
                        @if ($biz->balance > 0 && $state !== \App\Models\BusinessProfile::PAYMENT_AWAITING)
                            @php $openInvoice = $invoices->where('profile_id', $biz->id)->whereIn('status', ['Unpaid', 'Partially Paid'])->sortBy('due_date')->first(); @endphp
                            <div class="liv-btn-row">
                                <button
                                    type="button"
                                    data-profile-id="{{ $biz->id }}"
                                    data-invoice-id="{{ $openInvoice?->id }}"
                                    data-amount="{{ $biz->balance }}"
                                    data-business-name="{{ e($biz->company_name) }}"
                                    data-invoice-number="{{ e($openInvoice?->invoice_number ?? '') }}"
                                    onclick="window.openMakePaymentFromEl(this)"
                                    class="liv-btn-primary"
                                >Pay balance: ZMW {{ number_format($biz->balance, 2) }}</button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Tab Switcher -->
        <div class="liv-card" style="padding: 0.7rem 1rem; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            <button
                type="button"
                wire:click="setTab('invoices')"
                class="{{ $activeTab === 'invoices' ? 'liv-btn-primary' : 'liv-btn-secondary' }}"
                style="flex: none; padding: 0.5rem 0.95rem;"
            >
                Invoices ({{ $invoices->count() }})
            </button>
            <button
                type="button"
                wire:click="setTab('receipts')"
                class="{{ $activeTab === 'receipts' ? 'liv-btn-primary' : 'liv-btn-secondary' }}"
                style="flex: none; padding: 0.5rem 0.95rem;"
            >
                Receipts &amp; Payments ({{ $payments->count() }})
            </button>
        </div>

        <!-- Invoices Tab -->
        @if ($activeTab === 'invoices')
            <div class="liv-doc-table-wrap">
                @if ($invoices->isEmpty())
                    <div style="padding: 3rem 1rem; text-align: center;">
                        <p style="font-size: 0.9rem; font-weight: 700;">No invoices yet</p>
                        <p style="margin-top: 0.25rem; font-size: 0.78rem; color: #64748b;">
                            Invoices generated for your registered businesses will appear here.
                        </p>
                    </div>
                @else
                    <table class="liv-doc-table">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Business</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Due Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                @php
                                    $isPaid = strtolower((string) $invoice->status) === 'paid';
                                    $amountToPay = $invoice->status === 'Partially Paid'
                                        ? min((float) $invoice->amount, (float) ($invoice->businessProfile?->balance ?? $invoice->amount))
                                        : (float) $invoice->amount;
                                @endphp
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <span class="liv-doc-icon liv-doc-icon-blue">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                </svg>
                                            </span>
                                            <div>
                                                <div style="font-weight: 700;">{{ $invoice->invoice_number ?: 'INV-' . $invoice->id }}</div>
                                                <div style="font-size: 0.72rem; color: #64748b;">Issued {{ $invoice->created_at?->format('d M Y') }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="font-weight: 500;">{{ $invoice->businessProfile?->company_name ?? '—' }}</td>
                                    <td style="font-weight: 700; font-variant-numeric: tabular-nums;">ZMW {{ number_format((float) $invoice->amount, 2) }}</td>
                                    <td>
                                        <x-filament::badge :color="match ($invoice->status) { 'Paid' => 'success', 'Partially Paid' => 'info', 'Pending Verification' => 'warning', default => 'danger' }">
                                            {{ $invoice->status === 'Pending Verification' ? 'Awaiting approval' : $invoice->status }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="color: #64748b; white-space: nowrap;">
                                        {{ $invoice->due_date ? \Illuminate\Support\Carbon::parse($invoice->due_date)->format('d M Y') : '—' }}
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                            @if (! $isPaid && strtolower((string) $invoice->status) !== 'pending verification')
                                                <button
                                                    type="button"
                                                    data-profile-id="{{ $invoice->profile_id }}"
                                                    data-invoice-id="{{ $invoice->id }}"
                                                    data-amount="{{ $amountToPay }}"
                                                    data-business-name="{{ e($invoice->businessProfile?->company_name ?? 'Invoice Payment') }}"
                                                    data-invoice-number="{{ e($invoice->invoice_number ?? '') }}"
                                                    onclick="window.openMakePaymentFromEl(this)"
                                                    class="liv-icon-download-btn"
                                                    style="background: #1876c3; border-color: #1876c3; color: #ffffff; cursor: pointer;"
                                                >
                                                    Make Payment
                                                </button>
                                            @endif
                                            <a href="{{ route('profile.business.invoice.download', $invoice->profile_id) }}" target="_blank" class="liv-icon-download-btn">
                                                <svg style="width: 0.9rem; height: 0.9rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                Invoice PDF
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @else
            <!-- Receipts & Payments Tab -->
            <div class="liv-doc-table-wrap">
                @if ($payments->isEmpty())
                    <div style="padding: 3rem 1rem; text-align: center;">
                        <p style="font-size: 0.9rem; font-weight: 700;">No payment receipts recorded yet</p>
                        <p style="margin-top: 0.25rem; font-size: 0.78rem; color: #64748b;">
                            Once payments are recorded by Secretariat, your official receipts will appear here for download.
                        </p>
                    </div>
                @else
                    <table class="liv-doc-table">
                        <thead>
                            <tr>
                                <th>Receipt / Reference</th>
                                <th>Business</th>
                                <th>Method</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <span class="liv-doc-icon liv-doc-icon-green">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </span>
                                            <div style="font-weight: 700;">{{ $payment->status === 'verified' ? $payment->receipt_number : ($payment->reference ?: 'Payment #' . $payment->id) }}</div>
                                            @if ($payment->status === 'verified' && $payment->reference)
                                                <div style="font-size: 0.7rem; color: #94a3b8; font-family: ui-monospace, monospace;">{{ $payment->reference }}</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="font-weight: 500;">{{ $payment->profile?->company_name ?? '—' }}</td>
                                    <td>
                                        <x-filament::badge :color="$payment->gateway === 'lenco' ? 'info' : 'gray'">{{ $payment->payment_method ?: 'Payment' }}</x-filament::badge>
                                        <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 0.2rem;">{{ $payment->gateway === 'lenco' ? 'Online · approved when Lenco confirms' : 'Bank / deposit · approved by Secretariat' }}</div>
                                    </td>
                                    <td style="font-weight: 700; color: {{ $payment->status === 'verified' ? '#059669' : ($payment->status === 'rejected' ? '#94a3b8' : ($payment->status === 'initiated' ? '#2563eb' : '#d97706')) }}; font-variant-numeric: tabular-nums; {{ $payment->status === 'rejected' ? 'text-decoration: line-through;' : '' }}">
                                        ZMW {{ number_format((float) $payment->amount, 2) }}
                                    </td>
                                    <td style="color: #64748b; white-space: nowrap;">
                                        {{ $payment->payment_date ? \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d M Y') : '—' }}
                                    </td>
                                    <td style="text-align: right;">
                                        @if ($payment->status === 'verified' && ! blank($payment->receipt_pdf_path))
                                            <a href="{{ route('profile.business.receipt.download', $payment) }}" target="_blank" class="liv-icon-download-btn">
                                                <svg style="width: 0.9rem; height: 0.9rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                Receipt PDF
                                            </a>
                                        @elseif ($payment->status === 'initiated')
                                            <x-filament::badge color="info">Confirming with Lenco</x-filament::badge>
                                            <div style="margin-top: 0.35rem;">
                                                <button type="button" wire:click="checkLencoPayment({{ $payment->id }})" wire:loading.attr="disabled" class="liv-icon-download-btn">Check now</button>
                                            </div>
                                        @elseif ($payment->status === 'pending_verification')
                                            <x-filament::badge color="warning">Awaiting approval</x-filament::badge>
                                        @elseif ($payment->status === 'rejected')
                                            <x-filament::badge color="danger">Not approved</x-filament::badge>
                                            @if ($payment->rejection_reason)
                                                <div style="margin-top: 0.3rem; max-width: 18rem; margin-left: auto; font-size: 0.72rem; color: #b91c1c; text-align: right; white-space: normal;">{{ $payment->rejection_reason }}</div>
                                            @endif
                                        @else
                                            <span style="font-size: 0.74rem; color: #94a3b8;">Pending PDF</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
