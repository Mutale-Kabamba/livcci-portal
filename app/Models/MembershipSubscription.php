<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One calendar-year subscription per member (Constitution 16.1: financial year is 1 Jan – 31 Dec).
 */
class MembershipSubscription extends Model
{
    protected $fillable = [
        'business_profile_id', 'year', 'due_date', 'amount_due', 'amount_paid', 'paid_in_full_at', 'invoice_id',
        'amount_written_off', 'written_off_at', 'write_off_reference',
    ];

    protected function casts(): array
    {
        return [
            'amount_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'amount_written_off' => 'decimal:2',
            'written_off_at' => 'datetime',
            'paid_in_full_at' => 'datetime',
            'due_date' => 'date',
        ];
    }

    public function businessProfile()
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getOutstandingAttribute(): float
    {
        // Arrears written off by the Board (bad debts) are no longer owed.
        return max(0, round((float) $this->amount_due - (float) $this->amount_paid - (float) $this->amount_written_off, 2));
    }

    /** Constitution 16.2.1: the right to vote is lost 30 days after the due date. */
    public function votingLapsesAfter(): \Carbon\CarbonInterface
    {
        return $this->effectiveDueDate()->copy()->addDays(30)->endOfDay();
    }

    /**
     * Constitution 7.7.2: suspension when still unpaid on 31 March. For a member's first year
     * (due mid-year) the 90-day window of 16.2.1 is applied instead, whichever is later.
     */
    public function suspendsAfter(): \Carbon\CarbonInterface
    {
        $marchDeadline = \Illuminate\Support\Carbon::create($this->year, 3, 31)->endOfDay();
        if ($this->effectiveDueDate()->lte(\Illuminate\Support\Carbon::create($this->year, 1, 1)->endOfDay())) {
            return $marchDeadline; // ordinary renewal due 1 January
        }
        $ninetyDays = $this->effectiveDueDate()->copy()->addDays(90)->endOfDay();

        return $ninetyDays->greaterThan($marchDeadline) ? $ninetyDays : $marchDeadline;
    }

    public function effectiveDueDate(): \Carbon\CarbonInterface
    {
        return $this->due_date ?? \Illuminate\Support\Carbon::create($this->year, 1, 1);
    }

    public function isPaidInFull(): bool
    {
        return $this->paid_in_full_at !== null || $this->outstanding <= 0;
    }

    /**
     * Open (or fetch) a member's subscription for a calendar year.
     */
    public static function openFor(BusinessProfile $profile, int $year, ?Invoice $invoice = null, ?float $amountDue = null): self
    {
        $subscription = static::firstOrCreate(
            ['business_profile_id' => $profile->id, 'year' => $year],
            [
                // Renewals fall due on 1 January; a member's first year falls due on joining.
                'due_date' => (int) now()->year === $year ? now()->toDateString() : "{$year}-01-01",
                'amount_due' => $amountDue ?? (float) ($profile->annual_fee ?: $profile->membershipTier?->annual_fee ?: 0),
                'amount_paid' => 0,
                'invoice_id' => $invoice?->id,
            ],
        );

        if ($invoice && ! $subscription->invoice_id) {
            $subscription->update(['invoice_id' => $invoice->id]);
        }

        return $subscription;
    }
}
