<?php

namespace Tests\Feature;

use App\Filament\Resources\BoardMembers\Pages\EditBoardMember;
use App\Models\BoardMember;
use App\Models\User;
use App\Services\ChamberContentService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Board members' social links: picked per platform in the admin, shown as icons on /leadership. */
class BoardMemberLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_edits_links_as_platform_rows_and_they_are_stored_as_a_map(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        // Legacy free-text key, as entered with the old key/value field.
        $member = BoardMember::create(['name' => 'Jane Doe', 'position' => 'president', 'is_active' => true,
            'contact' => ['Facebook' => 'https://facebook.com/jane']]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        $page = Livewire::test(EditBoardMember::class, ['record' => $member->getRouteKey()]);
        $rows = array_values($page->get('data.contact'));
        $this->assertSame([['platform' => 'facebook', 'value' => 'https://facebook.com/jane']], $rows);

        $page->set('data.contact', [
            ['platform' => 'facebook', 'value' => 'https://facebook.com/jane'],
            ['platform' => 'linkedin', 'value' => 'https://www.linkedin.com/in/jane'],
            ['platform' => 'email', 'value' => 'jane@example.com'],
        ])->call('save')->assertHasNoFormErrors();

        $this->assertSame([
            'facebook' => 'https://facebook.com/jane',
            'linkedin' => 'https://www.linkedin.com/in/jane',
            'email' => 'jane@example.com',
        ], $member->fresh()->contact);
    }

    public function test_links_are_validated_per_platform(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'super_admin', 'email_verified_at' => now()]);
        $member = BoardMember::create(['name' => 'Jane Doe', 'position' => 'president', 'is_active' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(EditBoardMember::class, ['record' => $member->getRouteKey()])
            ->set('data.contact', [['platform' => 'linkedin', 'value' => 'not a link']])
            ->call('save')
            ->assertHasFormErrors();
    }

    public function test_public_page_receives_normalised_links(): void
    {
        BoardMember::create(['name' => 'Jane Doe', 'position' => 'president', 'is_active' => true,
            'contact' => ['Facebook' => 'https://facebook.com/jane', 'Twitter' => 'https://x.com/jane', 'fax' => '123']]);
        ChamberContentService::flush();

        $contact = (array) app(ChamberContentService::class)->board()[0]['contact'];
        $this->assertSame(['facebook' => 'https://facebook.com/jane', 'x' => 'https://x.com/jane'], $contact);
    }
}
