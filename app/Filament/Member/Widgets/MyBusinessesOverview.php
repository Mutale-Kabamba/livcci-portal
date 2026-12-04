<?php

namespace App\Filament\Member\Widgets;

use App\Filament\Member\Actions\AddBusinessAction;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class MyBusinessesOverview extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.member.widgets.my-businesses-overview';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function addBusinessAction(): Action
    {
        return AddBusinessAction::make();
    }

    public function getBusinesses(): Collection
    {
        return BusinessProfile::with(['payments' => fn ($q) => $q->latest('payment_date')->latest('id')])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();
    }

    public function getUnpaidInvoices(): Collection
    {
        $ids = $this->getBusinesses()->pluck('id');

        return Invoice::whereIn('profile_id', $ids)
            ->whereIn('status', ['Unpaid', 'Partially Paid'])
            ->oldest('id')
            ->get();
    }

    public function getUnpaidProfileIds(): array
    {
        return $this->getUnpaidInvoices()
            ->pluck('profile_id')
            ->unique()
            ->values()
            ->all();
    }

    public function getTotalOutstandingDues(): float
    {
        return (float) $this->getUnpaidInvoices()->sum('amount');
    }

    public function getFirstUnpaidInvoice(): ?Invoice
    {
        return $this->getUnpaidInvoices()->first();
    }

    public function getCompletionScore(BusinessProfile $profile): int
    {
        $acts = $this->getActivities($profile);
        $checks = [
            ! blank($profile->company_name),
            ! blank($profile->member_type),
            ! blank($profile->industry_sector),
            ! blank($profile->short_description),
            ! blank($profile->tpin),
            ! blank($profile->contact_email),
            ! blank($profile->phone),
            ! blank($profile->address),
            ! blank($profile->website_url),
            ! blank($profile->logo_url),
            count($acts) > 0,
        ];

        return (int) round((count(array_filter($checks)) / count($checks)) * 100);
    }

    public function getActivities(BusinessProfile $profile): array
    {
        $value = $profile->business_activities;
        if (is_array($value)) {
            return array_values(array_filter($value));
        }
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded));
            }

            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }

        return [];
    }
}
