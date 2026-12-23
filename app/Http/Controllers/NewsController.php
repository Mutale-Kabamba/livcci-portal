<?php

namespace App\Http\Controllers;

use App\Models\ChamberEvent;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function show(ChamberEvent $event): Response|\Illuminate\Http\RedirectResponse
    {
        // Chamber and partner events have their own page (agenda, tickets, registration).
        if ($event->isEvent()) {
            return redirect()->route('events.show', $event->slug);
        }

        $related = ChamberEvent::query()
            ->whereKeyNot($event->id)
            ->orderByRaw('CASE WHEN type = ? THEN 0 ELSE 1 END', [$event->type])
            ->latest('event_date')
            ->limit(3)
            ->get();

        return Inertia::render('NewsShow', [
            'event' => $this->present($event),
            'seo' => \App\Support\Seo::news($event),
            'related' => $related->map(fn (ChamberEvent $e) => $this->present($e))->all(),
        ]);
    }

    private function present(ChamberEvent $e): array
    {
        return [
            'id' => $e->id,
            'slug' => $e->slug,
            'title' => $e->title,
            'type' => $e->type ?: 'News',
            'event_date' => $e->event_date?->toDateString(),
            'event_end_date' => $e->event_end_date?->toDateString(),
            'is_upcoming' => $e->event_date !== null && $e->event_date->endOfDay()->isFuture(),
            'description' => $e->description,
            'image_url' => $e->image_url,
            'external_link' => $e->external_link,
        ];
    }
}
