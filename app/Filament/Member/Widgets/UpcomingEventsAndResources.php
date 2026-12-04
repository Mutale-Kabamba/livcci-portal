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
        return ChamberEvent::where('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->limit(4)
            ->get();
    }
}
