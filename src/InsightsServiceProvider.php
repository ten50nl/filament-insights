<?php

namespace Ten50\Insights;

use Illuminate\Support\ServiceProvider;
use Ten50\Insights\Components\Tracker;

class InsightsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/insights.php', 'insights');
        $this->app->singleton(Umami::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'insights');
        $this->loadViewComponentsAs('insights', [Tracker::class]);
        $this->publishes([__DIR__.'/../config/insights.php' => config_path('insights.php')], 'insights-config');
    }
}
