<?php

namespace App\Support;

/**
 * Single source of truth for the membership application: registration categories,
 * which documents each one needs, the tourism (ZTA) rule and the turnover brackets.
 *
 * Used by the public /apply form (sent to the browser), the backend validation,
 * the member portal "Add business" wizard and the admin document review.
 */
class ApplicationRequirements
{
    public const MAX_FILE_KB = 10240; // 10 MB

    public const MIMES = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_FILES = 5; // per document type that accepts several files

    /** Every document type the Chamber accepts. `multiple` types take several files. */
    public const DOCUMENTS = [
        // Universal
        'id_document' => ['label' => 'National ID (NRC) or Passport', 'hint' => 'Of the primary contact / owner.'],
        'tpin_certificate' => ['label' => 'ZRA TPIN Certificate'],
        'zra_tax_clearance' => ['label' => 'ZRA Tax Clearance Certificate'],
        // Incorporated company
        'pacra_incorporation_certificate' => ['label' => 'PACRA Certificate of Incorporation'],
        'pacra_form3' => ['label' => 'PACRA Form 3 or latest Annual Return', 'hint' => 'Showing directors and shareholders.'],
        // Business name
        'pacra_business_name_certificate' => ['label' => 'PACRA Certificate of Registration (Business Name)'],
        'partnership_deed' => ['label' => 'Partnership Deed'],
        // Foreign company
        'pacra_foreign_company_certificate' => ['label' => 'PACRA Certificate of Registration of a Foreign Company'],
        'zda_investment_licence' => ['label' => 'ZDA Investment Licence'],
        'work_permits' => ['label' => 'Work / Investor Permits', 'hint' => 'For key local representatives.', 'multiple' => true],
        // Cooperative
        'cooperative_certificate' => ['label' => 'Certificate of Registration (Registrar of Cooperatives)'],
        'executive_committee_list' => ['label' => 'List of Executive Committee Members'],
        'cooperative_bylaws' => ['label' => 'Cooperative By-Laws'],
        // Society / club / association
        'society_certificate' => ['label' => 'Certificate of Registration (Registrar of Societies)'],
        'office_bearers_list' => ['label' => 'List of Office Bearers'],
        'organisation_constitution' => ['label' => 'Organisation Constitution / Profile'],
        // Local authority & premises
        'lcc_levy_receipt' => ['label' => 'Livingstone City Council Business Levy Receipt', 'hint' => "This year's receipt or a provisional payment receipt. You can add more than one file.", 'multiple' => true],
        'market_stall_card' => ['label' => 'Market Stall Allocation Card'],
        'hawker_licence' => ["label" => "Hawker's / Peddler's Licence"],
        'rtsa_licence' => ['label' => 'RTSA Road Service Licence', 'hint' => 'For independent taxi / minibus operators.'],
        'fire_certificate' => ['label' => 'Fire Certificate', 'hint' => 'If you operate physical or hospitality premises.'],
        'health_permit' => ['label' => 'Health Permit', 'hint' => 'If you operate physical or hospitality premises.'],
        // Tourism
        'zta_licence' => ['label' => 'Zambia Tourism Agency (ZTA) Licence'],
        // Optional extras for everyone
        'company_profile' => ['label' => 'Company / Business Profile'],
        'napsa_certificate' => ['label' => 'NAPSA Certificate'],
        'wcfcb_certificate' => ['label' => 'WCFCB Certificate'],
        // Documents from before registration categories existed
        'certificate_of_incorporation' => ['label' => 'Certificate of Incorporation'],
    ];

    /** Required from every applicant, whatever the category. */
    public const UNIVERSAL_REQUIRED = ['id_document', 'tpin_certificate', 'zra_tax_clearance'];

    /** Accepted from every applicant, never required. */
    public const UNIVERSAL_OPTIONAL = ['company_profile', 'napsa_certificate', 'wcfcb_certificate'];

    public const CATEGORIES = [
        'company' => [
            'label' => 'Incorporated Company',
            'description' => 'Ltd, PLC or Company Limited by Guarantee',
            'registration_number' => ['field' => 'pacra_reg_no', 'label' => 'PACRA company registration number'],
            'required' => ['pacra_incorporation_certificate', 'pacra_form3', 'lcc_levy_receipt'],
            'optional' => ['fire_certificate', 'health_permit'],
        ],
        'business_name' => [
            'label' => 'PACRA Registered Business Name',
            'description' => 'Sole proprietorship or partnership',
            'subtypes' => ['sole_proprietorship' => 'Sole proprietorship', 'partnership' => 'Partnership'],
            'registration_number' => ['field' => 'pacra_reg_no', 'label' => 'PACRA business name registration number'],
            'required' => ['pacra_business_name_certificate', 'lcc_levy_receipt'],
            'required_for_subtype' => ['partnership' => ['partnership_deed']],
            'optional' => ['fire_certificate', 'health_permit'],
        ],
        'foreign' => [
            'label' => 'Foreign / External Company',
            'description' => 'Registered with PACRA as a foreign company',
            'registration_number' => ['field' => 'pacra_reg_no', 'label' => 'PACRA foreign company registration number'],
            'required' => ['pacra_foreign_company_certificate', 'lcc_levy_receipt'],
            'optional' => ['zda_investment_licence', 'work_permits'],
        ],
        'cooperative' => [
            'label' => 'Cooperative',
            'description' => 'Registered with the Registrar of Cooperatives',
            'registration_number' => ['field' => 'business_reg_number', 'label' => 'Cooperative registration number'],
            'required' => ['cooperative_certificate', 'executive_committee_list'],
            'optional' => ['lcc_levy_receipt', 'cooperative_bylaws'],
        ],
        'society' => [
            'label' => 'Society, Club or Association',
            'description' => 'NGOs, women or youth groups and similar',
            'registration_number' => ['field' => 'business_reg_number', 'label' => 'Society registration number'],
            'required' => ['society_certificate', 'office_bearers_list'],
            'optional' => ['organisation_constitution'],
        ],
        'micro' => [
            'label' => 'Local Council Micro Enterprise',
            'description' => 'Market stalls, tuntemba, hawkers, artisans and informal traders',
            'registration_number' => null,
            'required' => [],
            // At least one local-authority proof.
            'one_of' => ['lcc_levy_receipt', 'market_stall_card', 'hawker_licence'],
            'optional' => ['rtsa_licence'],
        ],
    ];

    /** For records and reporting only: the membership tier is set by employee count. */
    public const TURNOVER_BRACKETS = [
        'under_250k' => 'Below K250,000',
        '250k_800k' => 'K250,000 – K800,000',
        '800k_5m' => 'K800,001 – K5 million',
        '5m_20m' => 'K5 million – K20 million',
        'over_20m' => 'Above K20 million',
    ];

    public static function label(string $type): string
    {
        return self::DOCUMENTS[$type]['label'] ?? \Illuminate\Support\Str::headline($type);
    }

    public static function isMultiple(string $type): bool
    {
        return (bool) (self::DOCUMENTS[$type]['multiple'] ?? false);
    }

    public static function categoryLabel(?string $category): ?string
    {
        return self::CATEGORIES[$category]['label'] ?? null;
    }

    public static function categoryOptions(): array
    {
        return collect(self::CATEGORIES)->map(fn (array $c) => $c['label'])->all();
    }

    /**
     * What one applicant must and may upload.
     *
     * @return array{required: list<string>, optional: list<string>, one_of: list<string>}
     */
    public static function for(?string $category, ?string $subtype = null, bool $tourism = false): array
    {
        $def = self::CATEGORIES[$category] ?? null;

        $required = [...self::UNIVERSAL_REQUIRED, ...($def['required'] ?? [])];
        if ($subtype && isset($def['required_for_subtype'][$subtype])) {
            $required = [...$required, ...$def['required_for_subtype'][$subtype]];
        }
        if ($tourism) {
            $required[] = 'zta_licence';
        }

        $oneOf = $def['one_of'] ?? [];

        $optional = [...($def['optional'] ?? []), ...self::UNIVERSAL_OPTIONAL];
        // A partnership deed is shown (optional) to sole proprietors too, in case it applies.
        if (($def['subtypes'] ?? null) && ! in_array('partnership_deed', $required, true) && $category === 'business_name') {
            $optional = ['partnership_deed', ...$optional];
        }

        $required = array_values(array_unique($required));
        $optional = array_values(array_diff(array_unique($optional), $required, $oneOf));

        return ['required' => $required, 'optional' => $optional, 'one_of' => $oneOf];
    }

    /** Every document type this applicant may upload (required, one-of and optional). */
    public static function accepted(?string $category, ?string $subtype = null, bool $tourism = false): array
    {
        $set = self::for($category, $subtype, $tourism);

        return array_values(array_unique([...$set['required'], ...$set['one_of'], ...$set['optional']]));
    }

    /**
     * Laravel rules for `documents.*` uploads. Types that don't apply to this applicant get no
     * rules and are not stored, so leftovers from a category the applicant switched away from
     * never block the form.
     */
    public static function documentRules(?string $category, ?string $subtype = null, bool $tourism = false): array
    {
        $set = self::for($category, $subtype, $tourism);
        $accepted = self::accepted($category, $subtype, $tourism);
        $file = ['file', 'mimes:' . implode(',', self::MIMES), 'max:' . self::MAX_FILE_KB];

        $rules = ['documents' => ['nullable', 'array']];
        foreach (array_keys(self::DOCUMENTS) as $type) {
            if (! in_array($type, $accepted, true)) {
                continue;
            }
            $max = self::isMultiple($type) ? self::MAX_FILES : 1;
            $rules["documents.{$type}"] = [
                in_array($type, $set['required'], true) ? 'required' : 'nullable',
                'array',
                "max:{$max}",
            ];
            $rules["documents.{$type}.*"] = $file;
        }

        return $rules;
    }

    /** Data the public form needs to render the conditional uploads. */
    public static function forFrontend(): array
    {
        return [
            'categories' => collect(self::CATEGORIES)->map(fn (array $c, string $key) => [
                'key' => $key,
                'label' => $c['label'],
                'description' => $c['description'],
                'subtypes' => $c['subtypes'] ?? null,
                'registration_number' => $c['registration_number'],
                'required' => $c['required'],
                'required_for_subtype' => $c['required_for_subtype'] ?? (object) [],
                'one_of' => $c['one_of'] ?? [],
                'optional' => $c['optional'],
            ])->values()->all(),
            'documents' => collect(self::DOCUMENTS)->map(fn (array $d, string $key) => [
                'label' => $d['label'],
                'hint' => $d['hint'] ?? null,
                'multiple' => (bool) ($d['multiple'] ?? false),
            ])->all(),
            'universal_required' => self::UNIVERSAL_REQUIRED,
            'universal_optional' => self::UNIVERSAL_OPTIONAL,
            'turnover_brackets' => self::TURNOVER_BRACKETS,
            'max_file_mb' => self::MAX_FILE_KB / 1024,
            'max_files' => self::MAX_FILES,
            'mimes' => self::MIMES,
        ];
    }
}
