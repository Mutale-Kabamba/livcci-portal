<?php

namespace Tests\Feature\Finance;

use App\Filament\Resources\JournalEntries\Pages\CreateJournalEntry;
use App\Filament\Resources\JournalEntries\Pages\ListJournalEntries;
use App\Filament\Resources\JournalEntries\Pages\ViewJournalEntry;
use App\Models\Account;
use App\Models\FinanceAuditLog;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Finance\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class FinancePanelTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-04-15 09:00');
        $this->treasurer = User::factory()->create(['is_admin' => true, 'role' => 'treasurer', 'email_verified_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rentEntry(): JournalEntry
    {
        return app(LedgerService::class)->post(['entry_date' => now(), 'description' => 'April rent'], [
            ['account_id' => Account::where('code', '5100')->value('id'), 'debit' => 2500],
            ['account_id' => Account::system('bank')->id, 'credit' => 2500],
        ], $this->treasurer);
    }

    public function test_treasurer_and_super_admin_have_finance_rights_and_other_staff_do_not(): void
    {
        $super = User::factory()->create(['is_admin' => true, 'role' => 'super_admin']);
        $secretariat = User::factory()->create(['is_admin' => true, 'role' => 'secretariat', 'email_verified_at' => now()]);

        $this->assertTrue(Gate::forUser($this->treasurer)->allows('manage_finance'));
        $this->assertTrue(Gate::forUser($super)->allows('manage_finance'));
        $this->assertFalse(Gate::forUser($secretariat)->allows('manage_finance'));

        $this->actingAs($secretariat)->get('/admin/journal-entries')->assertForbidden();
        $this->actingAs($secretariat)->get('/admin/finance/trial-balance')->assertForbidden();
    }

    public function test_finance_pages_render(): void
    {
        $entry = $this->rentEntry();
        $this->actingAs($this->treasurer);

        foreach (['/admin/journal-entries', '/admin/journal-entries/create', "/admin/journal-entries/{$entry->id}",
            '/admin/accounts', '/admin/cost-centres', '/admin/financial-years', '/admin/finance-audit-logs',
            '/admin/finance/trial-balance', '/admin/finance/trial-balance?year=2027&as_at=2027-04-30'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/finance/trial-balance')->assertSee('The books balance.')->assertSee('Rent &amp; utilities', false);
        // A posted entry has no edit page.
        $this->get("/admin/journal-entries/{$entry->id}/edit")->assertForbidden();
    }

    public function test_treasurer_writes_a_draft_journal_then_posts_and_reverses_it(): void
    {
        $this->actingAs($this->treasurer);
        $rent = Account::where('code', '5100')->value('id');
        $bank = Account::system('bank')->id;

        Livewire::test(CreateJournalEntry::class)
            ->fillForm([
                'entry_date' => '2027-04-15', 'type' => 'manual', 'description' => 'April rent', 'reference' => 'CHQ 0042',
                'lines' => [
                    ['account_id' => $rent, 'debit' => 2500, 'credit' => null],
                    ['account_id' => $bank, 'debit' => null, 'credit' => 2000],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['lines']);
        $this->assertSame(0, JournalEntry::count());

        Livewire::test(CreateJournalEntry::class)
            ->fillForm([
                'entry_date' => '2027-04-15', 'type' => 'manual', 'description' => 'April rent', 'reference' => 'CHQ 0042',
                'lines' => [
                    ['account_id' => $rent, 'debit' => 2500, 'credit' => null],
                    ['account_id' => $bank, 'debit' => null, 'credit' => 2500],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = JournalEntry::firstOrFail();
        $this->assertTrue($entry->isDraft());
        $this->assertSame($this->treasurer->id, $entry->created_by);

        Livewire::test(ListJournalEntries::class)->callTableAction('post', $entry);
        $entry->refresh();
        $this->assertSame(JournalEntry::POSTED, $entry->status);
        $this->assertSame('JV-2027-00001', $entry->number);

        Livewire::test(ViewJournalEntry::class, ['record' => $entry->id])
            ->callAction('reverse', ['date' => '2027-04-16', 'reason' => 'Wrong account']);
        $this->assertSame(JournalEntry::REVERSED, $entry->fresh()->status);
        $this->assertEquals(0, app(LedgerService::class)->balance(Account::find($rent)));

        $this->assertSame(['journal.posted', 'journal.posted', 'journal.reversed'], FinanceAuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_closing_a_year_needs_drafts_cleared(): void
    {
        $this->actingAs($this->treasurer);
        $year = FinancialYear::forDate(now());
        app(LedgerService::class)->createDraft(['entry_date' => now(), 'description' => 'Draft'], [
            ['account_id' => Account::system('cash')->id, 'debit' => 10], ['account_id' => Account::system('bank')->id, 'credit' => 10],
        ]);

        Livewire::test(\App\Filament\Resources\FinancialYears\Pages\ManageFinancialYears::class)->callTableAction('close', $year);
        $this->assertTrue($year->fresh()->isOpen());

        JournalEntry::query()->delete();
        Livewire::test(\App\Filament\Resources\FinancialYears\Pages\ManageFinancialYears::class)->callTableAction('close', $year);
        $this->assertSame(FinancialYear::CLOSED, $year->fresh()->status);
    }
}
