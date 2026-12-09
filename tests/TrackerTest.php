<?php

use Illuminate\Support\Facades\Blade;
use Ten50\Insights\Widgets\InsightsOverview;
use Ten50\Insights\Widgets\TopPages;
use Ten50\Insights\Widgets\TopSources;

it('renders the tracker without query strings or hashes', function () {
    $html = Blade::render('<x-insights-tracker />');

    expect($html)->toContain('<script defer src="/_insights/script.js" data-website-id="site-1" data-host-url="/_insights" data-exclude-search="true" data-exclude-hash="true"></script>');
});

it('uses a website id passed to the component', function () {
    expect(Blade::render('<x-insights-tracker website-id="brand-2" />'))->toContain('data-website-id="brand-2"');
});

it('renders nothing when disabled or without a website id', function () {
    config(['insights.enabled' => false]);
    expect(trim(Blade::render('<x-insights-tracker />')))->toBe('');

    config(['insights.enabled' => true, 'insights.website_id' => null]);
    expect(trim(Blade::render('<x-insights-tracker />')))->toBe('');
});

it('labels pages, sources and durations in Dutch', function () {
    expect(TopPages::pageLabel('/'))->toBe('Homepage')
        ->and(TopPages::pageLabel('/nl/zoeken%20x'))->toBe('/nl/zoeken x')
        ->and(TopSources::CHANNELS['organicSearch'])->toBe('Zoekmachines zoals Google')
        ->and(InsightsOverview::duration(42))->toBe('42 s')
        ->and(InsightsOverview::duration(125))->toBe('2 min 05 s');
});
