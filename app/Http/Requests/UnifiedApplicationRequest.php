<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\ApplicationRequirements;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UnifiedApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return !auth()->check(); // Only guests can apply
    }

    protected function prepareForValidation(): void
    {
        $subtypes = ApplicationRequirements::CATEGORIES[$this->input('registration_category')]['subtypes'] ?? [];

        $this->merge([
            'is_tourism' => $this->boolean('is_tourism'),
            // A sub-type left over from another category is ignored, not an error.
            'registration_subtype' => $subtypes ? $this->input('registration_subtype') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $category = $this->input('registration_category');
        $subtype = $this->input('registration_subtype');
        $categories = ApplicationRequirements::CATEGORIES;
        $numberField = $categories[$category]['registration_number']['field'] ?? null;
        $phone = ['regex:/^(\+260|260|0)(9\d{8}|7\d{8})$/'];

        return [
            // Primary contact (also the login account)
            'full_name' => 'required|string|max:255',
            'contact_role' => 'required|string|max:120',
            'owner_director_phone' => ['required', ...$phone],
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'contact_person_name' => 'nullable|string|max:255',
            'contact_person_phone' => ['nullable', ...$phone],

            // Business details
            'company_name' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'industry_sector' => ['required', Rule::in(array_keys(config('industries.sectors', [])))],
            'number_of_employees' => 'required|integer|min:0',
            'turnover_bracket' => ['required', Rule::in(array_keys(ApplicationRequirements::TURNOVER_BRACKETS))],
            'member_type' => [
                'required',
                Rule::in(array_merge(
                    array_values(\App\Models\MembershipTier::applicationClasses()),
                    array_keys(\App\Models\MembershipTier::applicationClasses()),
                    ['Corporate', 'Ordinary', 'Associate', 'Cooperative'],
                )),
            ],
            'member_category' => 'required|string|max:255',
            'business_activities' => 'required',
            'short_description' => 'required|string|max:500',
            'contact_email' => 'required|email|max:255',
            'phone' => ['required', ...$phone],
            'website_url' => 'nullable|url|max:255',
            'social_links' => 'nullable|array',
            'social_links.linkedin' => 'nullable|url|max:255',
            'social_links.facebook' => 'nullable|url|max:255',
            'social_links.x' => 'nullable|url|max:255',
            'social_links.instagram' => 'nullable|url|max:255',
            'social_links.whatsapp' => 'nullable|url|max:255',

            // Registration category
            'registration_category' => ['required', Rule::in(array_keys($categories))],
            'registration_subtype' => [
                Rule::requiredIf(filled($categories[$category]['subtypes'] ?? null)),
                'nullable',
                Rule::in(array_keys($categories[$category]['subtypes'] ?? [])),
            ],
            'is_tourism' => 'boolean',
            'pacra_reg_no' => [
                Rule::requiredIf($numberField === 'pacra_reg_no'),
                'nullable', 'string', 'max:50', 'unique:business_profiles,pacra_reg_no',
            ],
            'business_reg_number' => [Rule::requiredIf($numberField === 'business_reg_number'), 'nullable', 'string', 'max:50'],

            // Tax compliance
            'tpin' => ['required', 'regex:/^\d{10}$/', 'unique:business_profiles,tpin'],
            'napsa_reg_number' => 'nullable|string|max:50',
            'wcfcb_number' => 'nullable|string|max:50',

            // Other uploads
            'logo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'proof_of_payment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',

            // Category documents: only the types that apply to this category are checked.
            ...ApplicationRequirements::documentRules($category, $subtype, $this->boolean('is_tourism')),

            // Declaration
            'declaration_agreed' => 'required|accepted',
            'terms_agreed' => 'required|accepted',
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'owner_director_phone' => 'phone number',
            'contact_role' => 'role / title',
            'turnover_bracket' => 'annual turnover',
            'registration_category' => 'registration category',
            'registration_subtype' => 'business type',
        ];
        foreach (ApplicationRequirements::DOCUMENTS as $type => $doc) {
            $attributes["documents.{$type}"] = $doc['label'];
            $attributes["documents.{$type}.*"] = $doc['label'];
        }

        return $attributes;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'password.required' => 'Password is required.',
            'password.confirmed' => 'Passwords do not match.',
            'company_name.required' => 'Company name is required.',
            'industry_sector.required' => 'Please select an industry sector.',
            'member_type.required' => 'Please select a membership type.',
            'member_category.required' => 'Please select a membership category.',
            'business_activities.required' => 'Please select at least one business activity.',
            'tpin.required' => 'TPIN is required.',
            'tpin.regex' => 'TPIN must be exactly 10 digits.',
            'tpin.unique' => 'This TPIN is already registered.',
            'pacra_reg_no.unique' => 'This PACRA registration number is already registered.',
            'contact_email.required' => 'Contact email is required.',
            'phone.required' => 'Phone number is required.',
            'phone.regex' => 'Phone number must be a valid Zambian number.',
            'number_of_employees.required' => 'Number of employees is required.',
            'pacra_reg_no.required' => 'The PACRA registration number is required for this category.',
            'business_reg_number.required' => 'The registration number is required for this category.',
            'documents.*.required' => 'Please upload the :attribute.',
            'documents.*.max' => 'You can upload up to :max files for the :attribute.',
            'documents.*.*.mimes' => 'The :attribute must be a PDF, JPG or PNG file.',
            'documents.*.*.max' => 'The :attribute must be 10 MB or smaller.',
            'declaration_agreed.required' => 'You must agree to the declaration.',
            'terms_agreed.required' => 'You must agree to the terms and conditions.',
        ];
    }

    public function withValidator($validator): void
    {
        // e.g. micro enterprises: at least one local-authority proof.
        $validator->after(function ($validator) {
            $oneOf = ApplicationRequirements::for($this->input('registration_category'))['one_of'];
            if ($oneOf === []) {
                return;
            }
            $uploaded = collect($oneOf)->contains(fn (string $type) => filled(array_filter((array) $this->file("documents.{$type}"))));
            if (! $uploaded) {
                $validator->errors()->add('documents.one_of', 'Upload at least one of: '
                    . collect($oneOf)->map(fn ($t) => ApplicationRequirements::label($t))->implode(', ') . '.');
            }
        });

        $validator->sometimes('business_activities', 'array|min:1|max:6', function ($input) {
            return is_array($input->business_activities);
        });

        $validator->sometimes('business_activities', [function ($attribute, $value, $fail) {
            if (!is_string($value)) {
                $fail('Business activities must be an array or a comma-separated string.');
                return;
            }

            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $items = array_values(array_filter(array_map('trim', $decoded), function ($item) {
                    return $item !== '';
                }));
            } else {
                $items = array_values(array_filter(array_map('trim', explode(',', $value)), function ($item) {
                    return $item !== '';
                }));
            }

            if (empty($items)) {
                $fail('Please select at least one business activity.');
            }
        }], function ($input) {
            return is_string($input->business_activities);
        });
    }
}
