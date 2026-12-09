<?php

namespace Ten50\Insights\Widgets;

use Ten50\Insights\InsightsPlugin;

class TopActions extends TopList
{
    protected static ?int $sort = -36;

    public static function canView(): bool
    {
        $plugin = InsightsPlugin::current();

        return $plugin !== null && $plugin->getEvents() !== [] && $plugin->isAvailable();
    }

    public function heading(): string
    {
        return 'Acties van bezoekers';
    }

    public function columnLabel(): string
    {
        return 'Keer';
    }

    public function emptyText(): string
    {
        return 'Nog geen acties gemeten in deze periode.';
    }

    protected function rows(): ?array
    {
        $events = $this->insights()->getEvents();
        $rows = $this->umami()->metrics($this->websiteId(), $this->period(), 'event', 100);

        if ($rows === null) {
            return null;
        }

        $counts = collect($rows)->pluck('count', 'label');

        return collect($events)
            ->map(fn (string $label, string $event) => ['label' => $label, 'count' => (int) ($counts[$event] ?? 0)])
            ->sortByDesc('count')
            ->values()
            ->all();
    }
}
