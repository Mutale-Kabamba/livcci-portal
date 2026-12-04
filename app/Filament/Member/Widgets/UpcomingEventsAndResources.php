<?php

namespace App\Filament\Member\Widgets;

use App\Models\ChamberEvent;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class UpcomingEventsAndResources extends Widget
{
    protected string $view = 'filament.member.widgets.upcoming-events-and-resources';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function getUpcomingEvents(): Collection
    {
        $today = now()->toDateString();

        $upcoming = ChamberEvent::query()
            ->where(function ($query) use ($today) {
                $query->where('event_date', '>=', $today)
                    ->orWhere('event_end_date', '>=', $today);
            })
            ->orderBy('event_date')
            ->limit(4)
            ->get();

        if ($upcoming->isNotEmpty()) {
            return $upcoming;
        }

        // Fall back to latest admin-posted chamber events so the dashboard never looks empty
        return ChamberEvent::query()
            ->latest('event_date')
            ->latest('id')
            ->limit(4)
            ->get();
    }
}
