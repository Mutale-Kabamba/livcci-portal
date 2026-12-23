<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Support\ApplicationRequirements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        MembershipTier::create(['class' => 'chamber', 'code' => 'chamber-a', 'name' => 'Category A', 'employee_band' => 'Up to 10 employees', 'min_employees' => null, 'max_employees' => 10, 'annual_fee' => 1800, 'is_active' => true]);
    }

    private static function pdf(string $name = 'doc'): UploadedFile
    {
        return UploadedFile::fake()->create("{$name}.pdf", 40, 'application/pdf');
    }

    private function payload(array $overrides = [], array $documents = []): array
    {
        $sector = array_key_first(config('industries.sectors'));

        return array_merge([
            'full_name' => 'Jane Banda', 'contact_role' => 'Owner', 'owner_director_phone' => '0970000001',
            'email' => 'jane@example.com', 'password' => 'Secret#Pass123', 'password_confirmation' => 'Secret#Pass123',
            'company_name' => 'Banda Traders', 'address' => 'Maramba Market, Livingstone',
            'industry_sector' => $sector, 'number_of_employees' => 3, 'turnover_bracket' => 'under_250k',
            'member_type' => 'Ordinary', 'member_category' => 'Category A', 'business_activities' => json_encode(['Retailers']),
            'short_description' => 'We sell groceries.', 'contact_email' => 'shop@example.com', 'phone' => '0970000000',
            'registration_category' => 'micro', 'is_tourism' => 0, 'tpin' => '1234567890',
            'declaration_agreed' => 1, 'terms_agreed' => 1,
            'documents' => array_merge([
                'id_document' => [self::pdf('id')],
                'tpin_certificate' => [self::pdf('tpin')],
                'zra_tax_clearance' => [self::pdf('clearance')],
                'market_stall_card' => [self::pdf('stall')],
            ], $documents),
        ], $overrides);
    }

    public function test_apply_page_sends_the_requirements(): void
    {
        $this->get('/apply')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Application/Create')
            ->has('requirements.categories', count(ApplicationRequirements::CATEGORIES))
            ->has('requirements.documents.lcc_levy_receipt')
            ->has('sectors'));
    }

    public function test_micro_enterprise_applies_with_one_local_authority_document(): void
    {
        $this->post('/apply', $this->payload())->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $profile = BusinessProfile::where('company_name', 'Banda Traders')->firstOrFail();
        $this->assertSame('micro', $profile->registration_category);
        $this->assertSame('Jane Banda', $profile->owner_director_name);
        $this->assertSame('Owner', $profile->contact_role);
        $this->assertSame('under_250k', $profile->turnover_bracket);
        $this->assertEqualsCanonicalizing(
            ['id_document', 'tpin_certificate', 'zra_tax_clearance', 'market_stall_card'],
            $profile->documents()->pluck('document_type')->all()
        );
        $this->assertSame([], $profile->missingDocuments());
    }

    public function test_micro_enterprise_without_any_local_authority_document_is_rejected(): void
    {
        $payload = $this->payload();
        unset($payload['documents']['market_stall_card']);

        $this->post('/apply', $payload)->assertSessionHasErrors('documents.one_of');
        $this->assertDatabaseCount('business_profiles', 0);
    }

    public function test_company_needs_pacra_documents_and_number(): void
    {
        $this->post('/apply', $this->payload(['registration_category' => 'company']))
            ->assertSessionHasErrors([
                'pacra_reg_no',
                'documents.pacra_incorporation_certificate',
                'documents.pacra_form3',
                'documents.lcc_levy_receipt',
            ]);
    }

    public function test_company_with_several_lcc_receipts(): void
    {
        $this->post('/apply', $this->payload(['registration_category' => 'company', 'pacra_reg_no' => '120190001234'], [
            'pacra_incorporation_certificate' => [self::pdf()],
            'pacra_form3' => [self::pdf()],
            'lcc_levy_receipt' => [self::pdf('receipt-1'), self::pdf('receipt-2')],
        ]))->assertSessionHasNoErrors();

        $profile = BusinessProfile::firstOrFail();
        $this->assertSame(2, $profile->documents()->where('document_type', 'lcc_levy_receipt')->count());
        // The market stall card was left over from the micro category and is not kept.
        $this->assertSame(0, $profile->documents()->where('document_type', 'market_stall_card')->count());
        $this->assertSame([], $profile->missingDocuments());
    }

    public function test_partnership_needs_a_deed_but_sole_proprietor_does_not(): void
    {
        $base = ['registration_category' => 'business_name', 'pacra_reg_no' => 'BN-1'];
        $docs = ['pacra_business_name_certificate' => [self::pdf()], 'lcc_levy_receipt' => [self::pdf()]];

        $this->post('/apply', $this->payload($base))->assertSessionHasErrors('registration_subtype');
        $this->post('/apply', $this->payload([...$base, 'registration_subtype' => 'partnership'], $docs))
            ->assertSessionHasErrors('documents.partnership_deed');
        $this->post('/apply', $this->payload([...$base, 'registration_subtype' => 'sole_proprietorship'], $docs))
            ->assertSessionHasNoErrors();
    }

    public function test_tourism_business_needs_a_zta_licence(): void
    {
        $this->post('/apply', $this->payload(['is_tourism' => 1]))->assertSessionHasErrors('documents.zta_licence');
        $this->post('/apply', $this->payload(['is_tourism' => 1], ['zta_licence' => [self::pdf()]]))->assertSessionHasNoErrors();

        $this->assertTrue(BusinessProfile::firstOrFail()->is_tourism);
    }

    public function test_universal_documents_are_required_and_file_types_checked(): void
    {
        $payload = $this->payload([], ['id_document' => [UploadedFile::fake()->create('id.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]]);
        unset($payload['documents']['zra_tax_clearance']);

        $this->post('/apply', $payload)->assertSessionHasErrors(['documents.zra_tax_clearance', 'documents.id_document.0']);
    }

    public function test_cooperative_uses_its_own_registration_number(): void
    {
        $this->post('/apply', $this->payload(['registration_category' => 'cooperative'], [
            'cooperative_certificate' => [self::pdf()], 'executive_committee_list' => [self::pdf()],
        ]))->assertSessionHasErrors('business_reg_number')->assertSessionDoesntHaveErrors('pacra_reg_no');
    }

    public function test_legacy_document_paths_still_show(): void
    {
        $profile = BusinessProfile::factory()->create([
            'registration_category' => null,
            'document_paths' => json_encode(['tpin_certificate' => 'documents/old-tpin.pdf']),
        ]);

        $items = collect($profile->documentItems())->keyBy('key');
        $this->assertStringStartsWith('/files/documents/old-tpin.pdf?expires=', $items['tpin_certificate']['url']);
        $this->assertNull($items['certificate_of_incorporation']['url']);
    }
}
