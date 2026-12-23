<?php

namespace App\Filament\Support;

use App\Models\BusinessProfile;
use App\Services\BusinessDocumentService;
use App\Support\ApplicationRequirements as Req;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Registration category fields and the category-driven document uploads, shared by the
 * member "Add business" wizard and "Edit my business". Mirrors the public /apply form.
 * Uploads use fields named doc_{type}; see fillDocuments() / takeDocuments().
 */
class RegistrationFields
{
    /** Category, subtype, registration number, tourism and turnover fields. */
    public static function category(bool $requireCategory = true): array
    {
        return [
            Radio::make('registration_category')
                ->label('How is the business registered?')
                ->options(Req::categoryOptions())
                ->descriptions(collect(Req::CATEGORIES)->map(fn (array $c) => $c['description'])->all())
                ->helperText('This decides which documents are needed.')
                ->columns(2)
                ->live()
                ->required($requireCategory)
                ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                    if (! array_key_exists((string) $get('registration_subtype'), Req::CATEGORIES[$state]['subtypes'] ?? [])) {
                        $set('registration_subtype', null);
                    }
                })
                ->columnSpanFull(),

            ToggleButtons::make('registration_subtype')
                ->label('Business type')
                ->inline()
                ->options(fn (Get $get): array => Req::CATEGORIES[$get('registration_category')]['subtypes'] ?? [])
                ->visible(fn (Get $get): bool => filled(Req::CATEGORIES[$get('registration_category')]['subtypes'] ?? null))
                ->required(fn (Get $get): bool => filled(Req::CATEGORIES[$get('registration_category')]['subtypes'] ?? null))
                ->live()
                ->columnSpanFull(),

            self::registrationNumber('pacra_reg_no', 'PACRA registration no.')
                ->unique('business_profiles', 'pacra_reg_no', ignoreRecord: true),
            self::registrationNumber('business_reg_number', 'Registration no.'),

            Toggle::make('is_tourism')
                ->label('Operates in Tourism, Hospitality or Travel')
                ->helperText('If on, a Zambia Tourism Agency (ZTA) licence is required.')
                ->live()
                ->columnSpanFull(),

            Select::make('turnover_bracket')
                ->label('Annual turnover')
                ->options(Req::TURNOVER_BRACKETS)
                ->native(false)
                ->helperText('For our records only; your category is set by employee count.'),
        ];
    }

    private static function registrationNumber(string $field, string $fallbackLabel): TextInput
    {
        $config = fn (Get $get): ?array => Req::CATEGORIES[$get('registration_category')]['registration_number'] ?? null;

        return TextInput::make($field)
            ->label(fn (Get $get): string => ($config($get)['field'] ?? null) === $field ? $config($get)['label'] : $fallbackLabel)
            // Businesses without a category still see (optional) PACRA, as before categories existed.
            ->visible(fn (Get $get): bool => ($config($get)['field'] ?? null) === $field
                || ($field === 'pacra_reg_no' && blank($get('registration_category'))))
            ->required(fn (Get $get): bool => ($config($get)['field'] ?? null) === $field)
            ->maxLength(50);
    }

    /**
     * One FileUpload per document type, shown only when it applies to the chosen category.
     * With $enforce, required types (and the micro "one of" group) must be uploaded.
     */
    public static function documents(bool $enforce = true): array
    {
        $fields = [
            Text::make('Choose how the business is registered to see the documents needed.')
                ->color('gray')
                ->visible(fn (Get $get): bool => blank($get('registration_category')) && $enforce)
                ->columnSpanFull(),
        ];

        foreach (Req::DOCUMENTS as $type => $def) {
            $multiple = Req::isMultiple($type);

            $fields[] = FileUpload::make("doc_{$type}")
                ->label($def['label'])
                ->helperText(function (Get $get) use ($type, $def): ?string {
                    $hint = $def['hint'] ?? null;
                    if (in_array($type, self::set($get)['one_of'], true)) {
                        return trim('At least one of the local authority documents is required. ' . ($hint ?? ''));
                    }

                    return $hint;
                })
                ->disk(BusinessDocumentService::disk())
                ->visibility('private')
                ->directory('documents')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(Req::MAX_FILE_KB)
                ->multiple($multiple)
                ->maxFiles($multiple ? Req::MAX_FILES : null)
                ->downloadable()
                ->openable()
                ->visible(fn (Get $get): bool => in_array($type, self::visibleTypes($get, $enforce), true))
                ->required(function (Get $get) use ($type, $enforce): bool {
                    if (! $enforce) {
                        return false;
                    }
                    $set = self::set($get);
                    if (in_array($type, $set['required'], true)) {
                        return true;
                    }

                    // "One of" group: each is required until any one of them has a file.
                    return in_array($type, $set['one_of'], true)
                        && collect($set['one_of'])->every(fn (string $t) => blank($get("doc_{$t}")));
                })
                ->validationMessages(['required' => "Please upload the {$def['label']}."]);
        }

        return $fields;
    }

    /** Form state for an existing business: doc_{type} => path (or list of paths). */
    public static function fillDocuments(BusinessProfile $profile): array
    {
        $state = [];
        foreach ($profile->documentPathsByType() as $type => $paths) {
            $state["doc_{$type}"] = Req::isMultiple($type) ? $paths : ($paths[0] ?? null);
        }

        return $state;
    }

    /**
     * Pull the doc_{type} fields out of submitted form data. Only fields that were shown are
     * present (hidden fields aren't submitted), so documents for other categories stay untouched.
     *
     * @return array<string, list<string>> type => paths
     */
    public static function takeDocuments(array &$data): array
    {
        $byType = [];
        foreach (array_keys(Req::DOCUMENTS) as $type) {
            if (array_key_exists("doc_{$type}", $data)) {
                $value = $data["doc_{$type}"];
                $byType[$type] = array_values(array_filter(is_array($value) ? $value : [$value], 'is_string'));
                unset($data["doc_{$type}"]);
            }
        }

        return $byType;
    }

    /** @return array{required: list<string>, optional: list<string>, one_of: list<string>} */
    private static function set(Get $get): array
    {
        $category = $get('registration_category');
        if (blank($category)) {
            return ['required' => [], 'optional' => [], 'one_of' => []];
        }

        return Req::for($category, $get('registration_subtype'), (bool) $get('is_tourism'));
    }

    private static function visibleTypes(Get $get, bool $enforce): array
    {
        if (blank($get('registration_category'))) {
            // Editing a business from before categories: show the documents it used to provide.
            return $enforce ? [] : array_keys(BusinessProfile::REQUIRED_DOCUMENTS);
        }

        $set = self::set($get);

        return [...$set['required'], ...$set['one_of'], ...$set['optional']];
    }
}
