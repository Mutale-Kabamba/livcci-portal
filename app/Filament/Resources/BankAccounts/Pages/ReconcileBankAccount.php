<?php

namespace App\Filament\Resources\BankAccounts\Pages;

use App\Filament\Resources\BankAccounts\BankAccountResource;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Models\CostCentre;
use App\Models\JournalLine;
use App\Services\Finance\BankReconciliationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

/**
 * Statement lines on the left, ledger lines on the right. Pick one of each to match them, auto-match the
 * obvious ones, or book a bank-only line (charges, fees, interest) straight to an account.
 */
class ReconcileBankAccount extends Page
{
    use InteractsWithRecord;

    protected static string $resource = BankAccountResource::class;

    protected string $view = 'filament.admin.finance.reconcile';

    public ?int $statementLineId = null;

    public ?int $ledgerLineId = null;

    #[Url(as: 'as_at')]
    public ?string $asAt = null;

    public ?string $statementBalance = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->asAt ??= now()->toDateString();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Reconcile · ' . $this->getRecord()->name;
    }

    private function bank(): BankAccount
    {
        return $this->getRecord();
    }

    private function service(): BankReconciliationService
    {
        return app(BankReconciliationService::class);
    }

    private function run(callable $fn, string $success): void
    {
        try {
            $fn();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->implode(' '))->send();
        }
    }

    public function getStatementLines(): Collection
    {
        return $this->bank()->statementLines()->where('status', BankStatementLine::UNMATCHED)->orderBy('transaction_date')->orderBy('id')->get();
    }

    public function getLedgerLines(): Collection
    {
        return $this->service()->unmatchedLedgerLines($this->bank());
    }

    public function getRecentlyMatched(): Collection
    {
        return $this->bank()->statementLines()->whereIn('status', [BankStatementLine::MATCHED, BankStatementLine::IGNORED])
            ->with('journalLine.entry')->latest('updated_at')->limit(15)->get();
    }

    public function getSummary(): array
    {
        $balance = is_numeric($this->statementBalance) ? (float) $this->statementBalance : null;

        return $this->service()->summary($this->bank(), Carbon::parse($this->asAt ?: now()), $balance);
    }

    public function selectStatement(int $id): void
    {
        $this->statementLineId = $this->statementLineId === $id ? null : $id;
    }

    public function selectLedger(int $id): void
    {
        $this->ledgerLineId = $this->ledgerLineId === $id ? null : $id;
    }

    public function matchSelected(): void
    {
        $statement = BankStatementLine::where('bank_account_id', $this->bank()->id)->find($this->statementLineId);
        $ledger = JournalLine::find($this->ledgerLineId);
        if (! $statement || ! $ledger) {
            Notification::make()->warning()->title('Pick one statement line and one ledger line.')->send();

            return;
        }
        $this->run(fn () => $this->service()->match($statement, $ledger, auth()->user()), 'Matched');
        $this->statementLineId = $this->ledgerLineId = null;
    }

    public function autoMatch(): void
    {
        $n = $this->service()->autoMatch($this->bank(), auth()->user());
        Notification::make()->{$n ? 'success' : 'info'}()->title($n ? "Matched {$n} lines" : 'Nothing obvious to match')->send();
    }

    public function unmatch(int $id): void
    {
        $line = BankStatementLine::where('bank_account_id', $this->bank()->id)->findOrFail($id);
        $this->run(fn () => $line->status === BankStatementLine::IGNORED ? $this->service()->ignore($line, false) : $this->service()->unmatch($line), 'Back on the list');
    }

    public function ignore(int $id): void
    {
        $line = BankStatementLine::where('bank_account_id', $this->bank()->id)->findOrFail($id);
        $this->run(fn () => $this->service()->ignore($line), 'Ignored');
    }

    public function bookAction(): Action
    {
        return Action::make('book')
            ->label('Book')
            ->icon(Heroicon::OutlinedPlusCircle)
            ->size('xs')
            ->link()
            ->modalHeading('Book this bank line to the ledger')
            ->modalDescription(fn (array $arguments) => ($line = BankStatementLine::find($arguments['line'] ?? null))
                ? $line->transaction_date->format('d M Y') . ' · ' . $line->description . ' · ZMW ' . number_format((float) $line->amount, 2)
                : null)
            ->schema([
                Select::make('account_id')->label('Account')->options(fn () => collect(Account::options())->map(fn ($group) => collect($group)->except($this->bank()->account_id)->all())->all())
                    ->searchable()->required()
                    ->default(fn (array $arguments) => (float) (BankStatementLine::find($arguments['line'] ?? null)?->amount) < 0 ? Account::system('bank_charges')->id : null),
                Select::make('cost_centre_id')->label('Cost centre')
                    ->options(fn () => CostCentre::where('is_active', true)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])),
                TextInput::make('description')->required()->default(fn (array $arguments) => BankStatementLine::find($arguments['line'] ?? null)?->description),
            ])
            ->action(function (array $data, array $arguments) {
                $line = BankStatementLine::where('bank_account_id', $this->bank()->id)->findOrFail($arguments['line']);
                $this->run(fn () => $this->service()->book($line, (int) $data['account_id'], $data['cost_centre_id'] ?? null, $data['description'], auth()->user()), 'Booked and matched');
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('autoMatch')->label('Auto-match')->icon(Heroicon::OutlinedSparkles)->action(fn () => $this->autoMatch()),
            BankAccountResource::importAction()->record($this->bank()),
            Action::make('signOff')
                ->label('Sign off reconciliation')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->schema([
                    TextInput::make('statement_balance')->label('Balance on the bank statement (ZMW)')->numeric()->required()
                        ->default(fn () => $this->getSummary()['statement_balance']),
                    Textarea::make('notes'),
                ])
                ->modalDescription(fn () => 'As at ' . Carbon::parse($this->asAt)->format('d M Y') . '. The reconciliation statement is saved with your name.')
                ->action(function (array $data) {
                    $rec = $this->service()->signOff($this->bank(), Carbon::parse($this->asAt), (float) $data['statement_balance'], $data['notes'] ?? null, auth()->user());
                    $diff = (float) $rec->difference;
                    Notification::make()->{abs($diff) < 0.005 ? 'success' : 'warning'}()
                        ->title(abs($diff) < 0.005 ? 'Reconciled: no difference' : 'Saved with a difference of ZMW ' . number_format($diff, 2))->send();
                }),
        ];
    }
}
