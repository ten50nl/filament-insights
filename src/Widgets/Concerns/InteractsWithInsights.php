<?php

namespace Ten50\Insights\Widgets\Concerns;

use Ten50\Insights\InsightsPlugin;
use Ten50\Insights\Period;
use Ten50\Insights\Umami;

trait InteractsWithInsights
{
    public static function canView(): bool
    {
        return InsightsPlugin::current()?->isAvailable() ?? false;
    }

    protected function insights(): InsightsPlugin
    {
        return InsightsPlugin::current() ?? InsightsPlugin::make();
    }

    protected function umami(): Umami
    {
        return app(Umami::class);
    }

    protected function websiteId(): string
    {
        return (string) $this->insights()->getWebsiteId();
    }

    protected function period(): Period
    {
        return $this->insights()->getPeriod();
    }

    protected function periodLabel(): string
    {
        return 'Afgelopen '.$this->insights()->getDays().' dagen';
    }

    protected static function number(int|float $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
