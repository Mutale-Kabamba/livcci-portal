<?php

namespace Tests\Feature;

use App\Filament\Member\Resources\MyBusinessResource\Pages\ListMyBusinesses;
use App\Models\BusinessProfile;
use App\Models\MembershipTier;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AddBusinessWizardTest extends TestCase
{
    use RefreshDatabase;

    private function mountWizard()
    {
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        foreach ([['chamber-a', 'Category A', 'Up to 10 employees', null, 10, 1800], ['chamber-b', 'Category B', '11–30 employees', 11, 30, 3000]] as [$code, $name, $band, $min, $max, $fee]) {
            MembershipTier::create(['class' => 'chamber', 'code' => $code, 'name' => $name, 'employee_band' => $band, 'min_employees' => $min, 'max_employees' => $max, 'annual_fee' => $fee, 'is_active' => true]);
        }
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user);
        Filament::setCurrentPanel('member');

        return Livewire::test(ListMyBusinesses::class)
            ->assertActionVisible('registerBusiness')
            ->mountAction('registerBusiness')
            ->assertActionMounted('registerBusiness');
    }

    private function validDetails(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Test Co', 'industry_sector' => 'Trade & Commerce', 'member_type' => 'Chamber Member',
            'short_description' => 'We trade.', 'contact_email' => 'a@b.co', 'phone' => '0970000000',
            'address' => 'Mosi-oa-Tunya Rd', 'owner_director_name' => 'Jane', 'owner_director_phone' => '0970000001',
            'tpin' => '1234567890', 'contact_role' => 'Owner',
            'registration_category' => 'micro',
            'doc_id_document' => self::pdf('id'),
            'doc_tpin_certificate' => self::pdf('tpin'),
            'doc_zra_tax_clearance' => self::pdf('clearance'),
            'doc_market_stall_card' => self::pdf('stall'),
        ], $overrides);
    }

    private static function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create("{$name}.pdf", 50, 'application/pdf');
    }

    public function test_wizard_renders_and_submits(): void
    {
        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->assertSchemaStateSet(['member_category' => 'Category B: 11–30 employees'])
            ->fillForm($this->validDetails(['business_activities' => ['Retailers', 'Wholesalers']]))
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $p = BusinessProfile::where('company_name', 'Test Co')->first();
        $this->assertNotNull($p);
        $this->assertSame('Category B: 11–30 employees', $p->member_category);
        $this->assertSame(15, (int) $p->number_of_employees);
        $this->assertSame(['Retailers', 'Wholesalers'], $p->business_activities);
        $this->assertSame('micro', $p->registration_category);
        $this->assertSame('Owner', $p->contact_role);
        $this->assertEqualsCanonicalizing(
            ['id_document', 'tpin_certificate', 'zra_tax_clearance', 'market_stall_card'],
            $p->documents()->pluck('document_type')->all()
        );
        foreach ($p->documents as $doc) {
            Storage::disk('local')->assertExists($doc->path);
        }
        $this->assertSame([], $p->missingDocuments());
    }

    public function test_company_needs_its_pacra_documents_and_number(): void
    {
        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->fillForm($this->validDetails(['business_activities' => ['Retailers'], 'registration_category' => 'company']))
            ->callMountedAction()
            ->assertHasFormErrors([
                'pacra_reg_no' => 'required',
                'doc_pacra_incorporation_certificate' => 'required',
                'doc_pacra_form3' => 'required',
                'doc_lcc_levy_receipt' => 'required',
            ]);

        $this->assertNull(BusinessProfile::where('company_name', 'Test Co')->first());
    }

    public function test_micro_enterprise_needs_one_local_authority_document(): void
    {
        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->fillForm($this->validDetails(['business_activities' => ['Retailers'], 'doc_market_stall_card' => null]))
            ->callMountedAction()
            ->assertHasFormErrors(['doc_lcc_levy_receipt' => 'required']);
    }

    public function test_tourism_business_needs_a_zta_licence(): void
    {
        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->fillForm($this->validDetails(['business_activities' => ['Retailers'], 'is_tourism' => true]))
            ->callMountedAction()
            ->assertHasFormErrors(['doc_zta_licence' => 'required']);
    }

    public function test_activities_are_offered_for_the_chosen_sector(): void
    {
        $lw = $this->mountWizard()->fillForm(['industry_sector' => 'Tourism & Hospitality']);

        $lw->assertFormFieldExists('business_activities', function (CheckboxList $field): bool {
            $options = array_keys($field->getOptions());

            return in_array('Lodges & Hotels', $options, true)
                && in_array('Tour Guiding Services', $options, true)
                && ! in_array('Wholesalers', $options, true)
                && count($options) === count(config('industries.sectors')['Tourism & Hospitality']);
        });
    }

    public function test_at_least_one_activity_is_required(): void
    {
        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->fillForm($this->validDetails(['business_activities' => []]))
            ->callMountedAction()
            ->assertHasFormErrors(['business_activities' => 'required']);
    }

    public function test_no_more_than_six_activities(): void
    {
        $seven = array_slice(config('industries.sectors')['Trade & Commerce'], 0, 7);

        $this->mountWizard()
            ->fillForm(['number_of_employees' => 15])
            ->fillForm($this->validDetails(['business_activities' => $seven]))
            ->callMountedAction()
            ->assertHasFormErrors(['business_activities' => 'max']);

        $this->assertNull(BusinessProfile::where('company_name', 'Test Co')->first());
    }

    public function test_changing_sector_clears_activities_from_the_old_sector(): void
    {
        $this->mountWizard()
            ->fillForm(['industry_sector' => 'Trade & Commerce'])
            ->fillForm(['business_activities' => ['Retailers', 'Wholesalers']])
            ->fillForm(['industry_sector' => 'Tourism & Hospitality'])
            ->assertSchemaStateSet(['business_activities' => []]);
    }
}
