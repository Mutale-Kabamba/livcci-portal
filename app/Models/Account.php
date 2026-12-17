<?php

namespace App\Models;

use App\Support\Finance\DefaultChartOfAccounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/** An account in the chart of accounts. */
class Account extends Model
{
    public const TYPES = [
        'asset' => 'Asset',
        'liability' => 'Liability',
        'equity' => 'Fund / equity',
        'income' => 'Income',
        'expense' => 'Expenditure',
    ];

    public const TYPE_COLORS = [
        'asset' => 'info',
        'liability' => 'warning',
        'equity' => 'gray',
        'income' => 'success',
        'expense' => 'danger',
    ];

    protected $fillable = ['code', 'name', 'type', 'subtype', 'is_dues', 'is_active', 'description', 'sort'];

    protected $casts = [
        'is_dues' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (Account $account): void {
            if ($account->system_key && $account->isDirty('type')) {
                throw new RuntimeException('The type of a system account cannot be changed.');
            }
            if ($account->isDirty('type') && $account->lines()->exists()) {
                throw new RuntimeException('An account with postings cannot change type.');
            }
        });

        static::deleting(function (Account $account): void {
            if ($account->system_key || $account->lines()->exists()) {
                throw new RuntimeException('System accounts and accounts with postings cannot be deleted. Deactivate it instead.');
            }
        });
    }

    /** The account automatic postings use for a role (e.g. 'bank', 'subscription_income'). */
    public static function system(string $key): self
    {
        $account = static::where('system_key', $key)->first();
        if (! $account) {
            DefaultChartOfAccounts::install();
            $account = static::where('system_key', $key)->firstOrFail();
        }

        return $account;
    }

    /** Assets and expenses grow with debits; the rest grow with credits. */
    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense'], true);
    }

    public function isBalanceSheet(): bool
    {
        return in_array($this->type, ['asset', 'liability', 'equity'], true);
    }

    public function label(): string
    {
        return $this->code . ' · ' . $this->name;
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** id => "code · name", grouped by type, for selects. */
    public static function options(bool $activeOnly = true): array
    {
        $options = [];
        static::query()->when($activeOnly, fn ($q) => $q->active())->orderBy('code')->get()
            ->each(function (Account $a) use (&$options) {
                $options[self::TYPES[$a->type] ?? $a->type][$a->id] = $a->label();
            });

        return $options;
    }
}
