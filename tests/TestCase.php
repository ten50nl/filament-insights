<?php

namespace Ten50\Insights\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Ten50\Insights\InsightsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [InsightsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('insights', array_merge($app['config']->get('insights'), [
            'enabled' => true,
            'url' => 'http://umami.test',
            'username' => 'klant',
            'password' => 'geheim',
            'website_id' => 'site-1',
        ]));
    }
}
