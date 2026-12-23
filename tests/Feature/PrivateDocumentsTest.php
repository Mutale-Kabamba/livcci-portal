<?php

namespace Tests\Feature;

use App\Models\BusinessDocument;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_document_links_are_signed_and_need_a_signed_in_user(): void
    {
        Storage::disk('local')->put('documents/1/nrc.pdf', 'PDF');
        $url = PrivateFiles::url('documents/1/nrc.pdf');

        $this->assertStringStartsWith('/files/documents/1/nrc.pdf?expires=', $url);
        $this->assertStringNotContainsString('/storage/', $url);

        $this->get($url)->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs($user)->get('/files/documents/1/nrc.pdf')->assertForbidden();
        $this->actingAs($user)->get(str_replace('nrc.pdf', 'other.pdf', $url))->assertForbidden();
    }

    public function test_only_private_folders_can_be_opened(): void
    {
        Storage::disk('local')->put('finance/audit/report.pdf', 'PDF');
        $user = User::factory()->create();

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('files.show', now()->addHour(), ['path' => 'finance/audit/report.pdf'], absolute: false);
        $this->actingAs($user)->get($url)->assertNotFound();
    }

    public function test_files_not_yet_moved_are_still_served_from_the_public_disk(): void
    {
        Storage::disk('public')->put('proof-payments/slip.jpg', 'JPG');
        $user = User::factory()->create();

        $this->actingAs($user)->get(PrivateFiles::url('proof-payments/slip.jpg'))->assertOk();
    }

    public function test_business_document_urls_are_private(): void
    {
        $profile = BusinessProfile::factory()->create();
        $doc = BusinessDocument::create(['business_profile_id' => $profile->id, 'document_type' => 'tpin_certificate', 'path' => 'documents/' . $profile->id . '/tpin.pdf']);

        $this->assertStringStartsWith('/files/documents/', $doc->url);
    }

    public function test_command_moves_files_off_the_public_disk(): void
    {
        Storage::disk('public')->put('documents/7/tcc.pdf', 'TCC');
        Storage::disk('public')->put('proof-of-payments/a.png', 'PNG');
        Storage::disk('public')->put('logos/keep.png', 'LOGO');

        $this->artisan('documents:make-private')->assertSuccessful();

        Storage::disk('local')->assertExists(['documents/7/tcc.pdf', 'proof-of-payments/a.png']);
        Storage::disk('public')->assertMissing(['documents/7/tcc.pdf', 'proof-of-payments/a.png']);
        Storage::disk('public')->assertExists('logos/keep.png');

        $this->artisan('documents:make-private')->assertSuccessful();
    }
}
