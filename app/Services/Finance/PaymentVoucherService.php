<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BoardMember;
use App\Models\FinanceAuditLog;
use App\Models\PaymentVoucher;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Spending controls (Financial Policy Manual):
 *  - every payment starts as a voucher with its expense lines and supporting document;
 *  - vouchers above the approval limit need a Board resolution reference before approval;
 *  - release needs two different authorised bank signatories, and posts Dr expense / Cr bank.
 */
class PaymentVoucherService
{
    public const LIMIT_SETTING = 'finance.board_approval_limit';

    public const DEFAULT_LIMIT = 10000;

    public function __construct(private LedgerService $ledger)
    {
    }

    public static function approvalLimit(): float
    {
        return (float) Setting::get(self::LIMIT_SETTING, self::DEFAULT_LIMIT);
    }

    /** Create or update a draft voucher and its lines. */
    public function saveDraft(array $data, array $lines, ?PaymentVoucher $voucher = null, ?User $by = null): PaymentVoucher
    {
        if ($voucher && ! $voucher->isDraft()) {
            throw ValidationException::withMessages(['voucher' => 'Only draft vouchers can be edited.']);
        }

        $lines = $this->cleanLines($lines, (int) $data['bank_account_id']);
        $header = collect($data)->only(['voucher_date', 'payee_id', 'bank_account_id', 'description', 'payee_invoice_ref',
            'supporting_document_path', 'board_resolution_ref'])->all();
        $header['amount'] = round(array_sum(array_column($lines, 'amount')), 2);

        return DB::transaction(function () use ($voucher, $header, $lines, $by) {
            if (! $voucher) {
                $voucher = PaymentVoucher::create($header + [
                    'number' => $this->nextNumber(Carbon::parse($header['voucher_date'])->year),
                    'status' => PaymentVoucher::DRAFT,
                    'prepared_by' => $by?->id ?? auth()->id(),
                ]);
            } else {
                $voucher->update($header);
                $voucher->lines()->delete();
            }
            $voucher->lines()->createMany($lines);

            return $voucher->load('lines');
        });
    }

    public function approve(PaymentVoucher $voucher, ?User $by = null, ?string $boardResolutionRef = null): PaymentVoucher
    {
        if (! $voucher->isDraft()) {
            throw ValidationException::withMessages(['voucher' => 'Only draft vouchers can be approved.']);
        }

        $ref = trim((string) ($boardResolutionRef ?: $voucher->board_resolution_ref));
        $limit = self::approvalLimit();
        if ((float) $voucher->amount > $limit && $ref === '') {
            throw ValidationException::withMessages([
                'board_resolution_ref' => 'Payments above ZMW ' . number_format($limit, 2) . ' need a Board resolution reference.',
            ]);
        }

        $voucher->update([
            'status' => PaymentVoucher::APPROVED,
            'board_resolution_ref' => $ref ?: null,
            'approved_by' => $by?->id ?? auth()->id(),
            'approved_at' => now(),
        ]);
        FinanceAuditLog::record('voucher.approved', "Approved {$voucher->number} for ZMW " . number_format((float) $voucher->amount, 2) . " to {$voucher->payee->name}", $voucher);

        return $voucher;
    }

    /**
     * Pay an approved voucher: record the cheque/transfer, the two signatories, and post it to the books.
     *
     * @param  array{payment_method: string, payment_reference?: ?string, paid_on: string, signatory_one_id: int, signatory_two_id: int}  $data
     */
    public function release(PaymentVoucher $voucher, array $data, ?User $by = null): PaymentVoucher
    {
        if ($voucher->status !== PaymentVoucher::APPROVED) {
            throw ValidationException::withMessages(['voucher' => 'Only approved vouchers can be released.']);
        }
        if (! array_key_exists($data['payment_method'] ?? '', PaymentVoucher::METHODS)) {
            throw ValidationException::withMessages(['payment_method' => 'Choose how it was paid.']);
        }
        if (in_array($data['payment_method'], ['cheque', 'eft', 'mobile_money'], true) && blank($data['payment_reference'] ?? null)) {
            throw ValidationException::withMessages(['payment_reference' => 'Enter the cheque or transaction number.']);
        }

        $one = (int) ($data['signatory_one_id'] ?? 0);
        $two = (int) ($data['signatory_two_id'] ?? 0);
        if (! $one || ! $two || $one === $two) {
            throw ValidationException::withMessages(['signatory_two_id' => 'Two different signatories must sign the payment.']);
        }
        if (BoardMember::whereIn('id', [$one, $two])->where('is_active', true)->where('is_bank_signatory', true)->count() !== 2) {
            throw ValidationException::withMessages(['signatory_two_id' => 'Both signatories must be authorised bank signatories.']);
        }

        return DB::transaction(function () use ($voucher, $data, $by, $one, $two) {
            $voucher = PaymentVoucher::whereKey($voucher->id)->lockForUpdate()->with(['lines', 'payee', 'bankAccount'])->firstOrFail();

            $lines = $voucher->lines->map(fn ($l) => [
                'account_id' => $l->account_id, 'cost_centre_id' => $l->cost_centre_id,
                'description' => $l->description, 'debit' => $l->amount,
            ])->all();
            $lines[] = [
                'account_id' => $voucher->bankAccount->account_id,
                'credit' => $voucher->amount,
                'description' => (PaymentVoucher::METHODS[$data['payment_method']] ?? $data['payment_method']) . ' ' . ($data['payment_reference'] ?? ''),
            ];

            $entry = $this->ledger->post([
                'entry_date' => $data['paid_on'],
                'description' => "{$voucher->number}: {$voucher->payee->name}: {$voucher->description}",
                'reference' => $data['payment_reference'] ?? $voucher->number,
                'source' => $voucher,
                'source_event' => 'paid',
                'type' => 'auto',
            ], $lines, $by);

            $voucher->update([
                'status' => PaymentVoucher::PAID,
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'paid_on' => Carbon::parse($data['paid_on'])->toDateString(),
                'signatory_one_id' => $one,
                'signatory_two_id' => $two,
                'released_by' => $by?->id ?? auth()->id(),
                'released_at' => now(),
                'journal_entry_id' => $entry->id,
            ]);
            FinanceAuditLog::record('voucher.paid', "Released {$voucher->number} ({$entry->number}), signed by "
                . BoardMember::find($one)?->name . ' and ' . BoardMember::find($two)?->name, $voucher);

            return $voucher->fresh();
        });
    }

    public function cancel(PaymentVoucher $voucher, string $reason): PaymentVoucher
    {
        if (! in_array($voucher->status, [PaymentVoucher::DRAFT, PaymentVoucher::APPROVED], true)) {
            throw ValidationException::withMessages(['voucher' => 'Paid vouchers are voided, not cancelled.']);
        }
        $voucher->update(['status' => PaymentVoucher::CANCELLED, 'status_reason' => $reason]);
        FinanceAuditLog::record('voucher.cancelled', "Cancelled {$voucher->number}: {$reason}", $voucher);

        return $voucher;
    }

    /** Undo a paid voucher (stopped cheque, failed transfer): reverses its journal entry. */
    public function void(PaymentVoucher $voucher, string $reason, ?string $date = null, ?User $by = null): PaymentVoucher
    {
        if ($voucher->status !== PaymentVoucher::PAID) {
            throw ValidationException::withMessages(['voucher' => 'Only paid vouchers can be voided.']);
        }

        return DB::transaction(function () use ($voucher, $reason, $date, $by) {
            if ($voucher->journalEntry?->isPosted()) {
                $this->ledger->reverse($voucher->journalEntry, "{$voucher->number} voided: {$reason}", $date, $by);
            }
            $voucher->update(['status' => PaymentVoucher::VOID, 'status_reason' => $reason]);
            FinanceAuditLog::record('voucher.voided', "Voided {$voucher->number}: {$reason}", $voucher);

            return $voucher;
        });
    }

    public function nextNumber(int $year): string
    {
        $prefix = 'PV-' . $year . '-';
        $last = PaymentVoucher::where('number', 'like', $prefix . '%')->orderByDesc('number')->value('number');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    private function cleanLines(array $lines, int $bankAccountId): array
    {
        $payFrom = BankAccount::find($bankAccountId)?->account_id;
        $clean = [];
        foreach ($lines as $line) {
            $amount = round((float) ($line['amount'] ?? 0), 2);
            if ($amount == 0.0 && empty($line['account_id'])) {
                continue;
            }
            if ($amount <= 0) {
                throw ValidationException::withMessages(['lines' => 'Each line needs an amount above zero.']);
            }
            $account = Account::find($line['account_id'] ?? null);
            if (! $account || ! $account->is_active) {
                throw ValidationException::withMessages(['lines' => 'Each line needs an active account.']);
            }
            if ($account->id === $payFrom) {
                throw ValidationException::withMessages(['lines' => 'A line cannot charge the account the money is paid from.']);
            }
            $clean[] = [
                'account_id' => $account->id,
                'cost_centre_id' => $line['cost_centre_id'] ?? null,
                'description' => $line['description'] ?? null,
                'amount' => $amount,
            ];
        }
        if (! $clean) {
            throw ValidationException::withMessages(['lines' => 'Add at least one line: what the money is for.']);
        }

        return $clean;
    }
}
