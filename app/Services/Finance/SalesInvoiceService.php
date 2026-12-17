<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\CostCentre;
use App\Models\Customer;
use App\Models\FinanceAuditLog;
use App\Models\SalesInvoice;
use App\Models\SalesReceipt;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Non-membership billing (accrual):
 *  - issue    Dr Other receivables / Cr income per line (BDS, sponsorship, ...), on the line's cost centre
 *  - receipt  Dr Bank / Cr Other receivables
 *  - void     reverses the issue (only while nothing has been received)
 */
class SalesInvoiceService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function saveDraft(array $data, array $lines, ?SalesInvoice $invoice = null, ?User $by = null): SalesInvoice
    {
        if ($invoice && ! $invoice->isDraft()) {
            throw ValidationException::withMessages(['invoice' => 'Only draft invoices can be edited.']);
        }

        $customer = Customer::findOrFail($data['customer_id']);
        $eventCentre = ! empty($data['chamber_event_id']) ? CostCentre::forEvent(\App\Models\ChamberEvent::findOrFail($data['chamber_event_id']))->id : null;

        $clean = [];
        foreach ($lines as $line) {
            $service = ! empty($line['service_id']) ? Service::find($line['service_id']) : null;
            $qty = round((float) ($line['quantity'] ?? 1), 2);
            $price = isset($line['unit_price']) && $line['unit_price'] !== '' ? round((float) $line['unit_price'], 2) : ($service?->priceFor($customer) ?? 0);
            $accountId = $line['account_id'] ?? $service?->account_id;
            if (! $service && blank($line['description'] ?? null) && ! $accountId) {
                continue;
            }
            if ($qty <= 0 || $price <= 0) {
                throw ValidationException::withMessages(['lines' => 'Each line needs a quantity and a price above zero.']);
            }
            $account = Account::find($accountId);
            if (! $account || $account->type !== 'income') {
                throw ValidationException::withMessages(['lines' => 'Each line needs an income account.']);
            }
            $clean[] = [
                'service_id' => $service?->id,
                'description' => ($line['description'] ?? null) ?: ($service?->name ?? $account->name),
                'quantity' => $qty,
                'unit_price' => $price,
                'amount' => round($qty * $price, 2),
                'account_id' => $account->id,
                'cost_centre_id' => ($line['cost_centre_id'] ?? null) ?: ($eventCentre ?? $service?->cost_centre_id),
            ];
        }
        if (! $clean) {
            throw ValidationException::withMessages(['lines' => 'Add at least one line.']);
        }

        $issueDate = Carbon::parse($data['issue_date'] ?? now());
        $header = [
            'customer_id' => $customer->id,
            'chamber_event_id' => $data['chamber_event_id'] ?? null,
            'issue_date' => $issueDate->toDateString(),
            'due_date' => Carbon::parse($data['due_date'] ?? $issueDate->copy()->addDays(30))->toDateString(),
            'notes' => $data['notes'] ?? null,
            'total' => round(array_sum(array_column($clean, 'amount')), 2),
        ];

        return DB::transaction(function () use ($invoice, $header, $clean, $by, $issueDate) {
            if ($invoice) {
                $invoice->update($header);
                $invoice->lines()->delete();
            } else {
                $invoice = SalesInvoice::create($header + [
                    'number' => $this->nextNumber('SI', $issueDate->year, SalesInvoice::class),
                    'status' => SalesInvoice::DRAFT,
                    'created_by' => $by?->id ?? auth()->id(),
                ]);
            }
            $invoice->lines()->createMany($clean);

            return $invoice->load('lines');
        });
    }

    public function issue(SalesInvoice $invoice, ?User $by = null): SalesInvoice
    {
        if (! $invoice->isDraft()) {
            throw ValidationException::withMessages(['invoice' => 'This invoice is already issued.']);
        }

        return DB::transaction(function () use ($invoice, $by) {
            $invoice->load(['lines', 'customer']);
            $lines = [['account_id' => Account::system('other_receivables')->id, 'debit' => $invoice->total,
                'business_profile_id' => $invoice->customer->business_profile_id, 'description' => $invoice->customer->name]];
            foreach ($invoice->lines as $line) {
                $lines[] = ['account_id' => $line->account_id, 'cost_centre_id' => $line->cost_centre_id, 'credit' => $line->amount, 'description' => $line->description];
            }

            $entry = $this->ledger->post([
                'entry_date' => $invoice->issue_date,
                'description' => "Invoice {$invoice->number}: {$invoice->customer->name}",
                'reference' => $invoice->number,
                'source' => $invoice,
                'source_event' => 'issued',
                'type' => 'auto',
            ], $lines, $by);

            $invoice->update(['status' => SalesInvoice::ISSUED, 'journal_entry_id' => $entry->id, 'issued_at' => now()]);
            FinanceAuditLog::record('sales_invoice.issued', "Issued {$invoice->number} to {$invoice->customer->name} for ZMW " . number_format((float) $invoice->total, 2), $invoice);

            return $invoice;
        });
    }

    /** @param array{received_on: string, amount: float|string, method: string, bank_account_id: int, reference?: ?string} $data */
    public function receive(SalesInvoice $invoice, array $data, ?User $by = null): SalesReceipt
    {
        if (! in_array($invoice->status, [SalesInvoice::ISSUED, SalesInvoice::PART_PAID], true)) {
            throw ValidationException::withMessages(['invoice' => 'Only issued, unpaid invoices take payments.']);
        }
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0 || $amount - $invoice->balance() > 0.005) {
            throw ValidationException::withMessages(['amount' => 'The amount must be above zero and no more than the ZMW ' . number_format($invoice->balance(), 2) . ' still owed.']);
        }
        $bank = BankAccount::findOrFail($data['bank_account_id']);

        return DB::transaction(function () use ($invoice, $data, $amount, $bank, $by) {
            $date = Carbon::parse($data['received_on']);
            $receipt = $invoice->receipts()->create([
                'number' => $this->nextNumber('SR', $date->year, SalesReceipt::class),
                'bank_account_id' => $bank->id,
                'received_on' => $date->toDateString(),
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'received_by' => $by?->id ?? auth()->id(),
            ]);

            $entry = $this->ledger->post([
                'entry_date' => $date,
                'description' => "Receipt {$receipt->number} on {$invoice->number}: {$invoice->customer->name}",
                'reference' => $data['reference'] ?? $receipt->number,
                'source' => $receipt,
                'source_event' => 'received',
                'type' => 'auto',
            ], [
                ['account_id' => $bank->account_id, 'debit' => $amount, 'description' => SalesReceipt::METHODS[$data['method']] ?? $data['method']],
                ['account_id' => Account::system('other_receivables')->id, 'credit' => $amount, 'business_profile_id' => $invoice->customer->business_profile_id, 'description' => $invoice->number],
            ], $by);
            $receipt->update(['journal_entry_id' => $entry->id]);

            $paid = round((float) $invoice->amount_paid + $amount, 2);
            $invoice->update(['amount_paid' => $paid, 'status' => $paid + 0.005 >= (float) $invoice->total ? SalesInvoice::PAID : SalesInvoice::PART_PAID]);
            FinanceAuditLog::record('sales_invoice.receipt', "Received ZMW " . number_format($amount, 2) . " on {$invoice->number} ({$receipt->number})", $invoice);

            return $receipt;
        });
    }

    public function void(SalesInvoice $invoice, string $reason, ?User $by = null): SalesInvoice
    {
        if ($invoice->receipts()->exists()) {
            throw ValidationException::withMessages(['invoice' => 'Money has been received on this invoice: it cannot be voided.']);
        }
        if (! in_array($invoice->status, [SalesInvoice::DRAFT, SalesInvoice::ISSUED], true)) {
            throw ValidationException::withMessages(['invoice' => 'This invoice cannot be voided.']);
        }

        return DB::transaction(function () use ($invoice, $reason, $by) {
            if ($invoice->journalEntry?->isPosted()) {
                $this->ledger->reverse($invoice->journalEntry, "{$invoice->number} voided: {$reason}", null, $by);
            }
            $invoice->update(['status' => SalesInvoice::VOID, 'void_reason' => $reason]);
            FinanceAuditLog::record('sales_invoice.voided', "Voided {$invoice->number}: {$reason}", $invoice);

            return $invoice;
        });
    }

    private function nextNumber(string $prefix, int $year, string $model): string
    {
        $base = "{$prefix}-{$year}-";
        $last = $model::where('number', 'like', $base . '%')->orderByDesc('number')->value('number');
        $n = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }
}
