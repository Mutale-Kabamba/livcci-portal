<?php

namespace App\Support;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Sectors and their activities (config/industries.php), shared by every
 * portal form so they match the public application form.
 */
class BusinessActivities
{
    /** @return array<string, list<string>> */
    public static function all(): array
    {
        return config('industries.sectors', []);
    }

    public static function max(): int
    {
        return (int) config('industries.max_activities', 6);
    }

    /** @return list<string> */
    public static function sectors(): array
    {
        return array_keys(static::all());
    }

    /** @return list<string> */
    public static function forSector(?string $sector): array
    {
        return static::all()[$sector] ?? [];
    }

    /**
     * Sector picker. Changing the sector drops activities that belong to the
     * old sector, like the public form.
     */
    public static function sectorSelect(string $label = 'Business sector'): Select
    {
        return Select::make('industry_sector')
            ->label($label)
            ->placeholder('Choose a sector')
            ->native(false)
            ->options(function (?\Illuminate\Database\Eloquent\Model $record): array {
                return collect(static::sectors())
                    ->push($record?->industry_sector)
                    ->filter()
                    ->unique()
                    ->mapWithKeys(fn (string $v): array => [$v => $v])
                    ->all();
            })
            ->live()
            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                $allowed = static::forSector($state);
                $set('business_activities', array_values(array_intersect((array) $get('business_activities'), $allowed)));
            })
            ->required();
    }

    /**
     * Pill-style activity picker for the chosen sector (up to 6).
     * Saved activities not on the list stay visible so nothing is lost.
     */
    public static function activitiesField(bool $required = true): CheckboxList
    {
        $max = static::max();

        return CheckboxList::make('business_activities')
            ->label('Business activities')
            ->helperText(fn (Get $get): string => filled($get('industry_sector'))
                ? "Select up to {$max} activities that best describe your business."
                : 'Select a business sector first to see its activities.')
            ->options(function (Get $get): array {
                $options = array_merge(static::forSector($get('industry_sector')), (array) $get('business_activities'));

                return collect($options)->filter()->unique()->mapWithKeys(fn (string $v): array => [$v => $v])->all();
            })
            ->live()
            ->disableOptionWhen(function (Get $get, string $value) use ($max): bool {
                $selected = (array) $get('business_activities');

                return count($selected) >= $max && ! in_array($value, $selected, true);
            })
            ->required($required)
            ->rules(['array', "max:{$max}"])
            ->validationMessages([
                'max' => "You can select up to {$max} activities only.",
                'required' => 'Please select at least one business activity.',
            ])
            ->extraAttributes(['class' => 'liv-activity-chips'])
            ->columnSpanFull();
    }
}
