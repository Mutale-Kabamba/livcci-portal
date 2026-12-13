<?php

namespace Tests\Feature;

use App\Models\PortalDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Only chamber documents marked "Show on public website" appear on /publications.
 * "Visible to Members" (is_public) alone must never publish a document.
 */
class PublicationsPageTest extends TestCase
{
    use RefreshDatabase;

    private function doc(array $attrs): PortalDocument
    {
        return PortalDocument::create(array_merge([
            'title' => 'Doc', 'scope' => 'chamber', 'category' => 'Policy',
            'file_path' => 'portal-documents/doc.pdf', 'is_public' => true, 'show_on_website' => false,
            'document_date' => now()->toDateString(),
        ], $attrs));
    }

    public function test_only_documents_marked_for_the_website_are_listed(): void
    {
        $shown = $this->doc(['title' => 'Constitution', 'show_on_website' => true]);
        $this->doc(['title' => 'AGM Minutes', 'category' => 'Minutes']); // members only
        $this->doc(['title' => 'Member quote', 'scope' => 'member', 'category' => 'Quotation', 'show_on_website' => true]);

        $this->get(route('publications'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Publications')
                ->has('documents', 1)
                ->where('documents.0.id', $shown->id)
                ->where('documents.0.type', 'PDF')
                ->where('documents.0.url', '/storage/portal-documents/doc.pdf'));
    }

    public function test_page_renders_with_no_documents(): void
    {
        $this->get(route('publications'))->assertOk()->assertInertia(fn ($page) => $page->has('documents', 0));
    }
}
