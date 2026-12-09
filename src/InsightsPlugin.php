<?php

namespace Ten50\Insights;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Ten50\Insights\Widgets\InsightsOverview;
use Ten50\Insights\Widgets\TopActions;
use Ten50\Insights\Widgets\TopPages;
use Ten50\Insights\Widgets\TopSources;
use Ten50\Insights\Widgets\VisitorsChart;
use Throwable;

class InsightsPlugin implements Plugin
{
    public const ID = 'ten50-insights';

    protected Closure|string|null $website = null;

    protected array $events = [];

    protected int $days = 30;

    protected ?Closure $visible = null;

    protected ?array $widgets = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function current(): ?static
    {
        try {
            $panel = Filament::getCurrentPanel();

            return $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        $panel->widgets($this->getWidgets());
    }

    public function boot(Panel $panel): void {}

    public function website(Closure|string|null $website): static
    {
        $this->website = $website;

        return $this;
    }

    public function events(array $events): static
    {
        $this->events = $events;

        return $this;
    }

    public function days(int $days): static
    {
        $this->days = max(1, $days);

        return $this;
    }

    public function visible(?Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function widgets(array $widgets): static
    {
        $this->widgets = $widgets;

        return $this;
    }

    public function getWidgets(): array
    {
        return $this->widgets ?? [
            InsightsOverview::class,
            VisitorsChart::class,
            TopPages::class,
            TopSources::class,
            TopActions::class,
        ];
    }

    public function getWebsiteId(): ?string
    {
        $website = $this->website instanceof Closure ? ($this->website)() : $this->website;
        $website = filled($website) ? $website : config('insights.website_id');

        return filled($website) ? (string) $website : null;
    }

    public function getEvents(): array
    {
        return $this->events;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function getPeriod(): Period
    {
        return Period::lastDays($this->days);
    }

    public function isAvailable(): bool
    {
        if (! app(Umami::class)->configured() || $this->getWebsiteId() === null) {
            return false;
        }

        return $this->visible === null || (bool) ($this->visible)();
    }
}
