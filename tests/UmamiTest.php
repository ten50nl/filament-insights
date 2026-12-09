<?php

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ten50\Insights\Period;
use Ten50\Insights\Umami;

function period(): Period
{
    return Period::lastDays(3, 'Europe/Amsterdam', CarbonImmutable::parse('2026-12-09 14:00', 'Europe/Amsterdam'));
}

it('logs in once and reads the stats of a website', function () {
    Http::fake([
        'umami.test/api/auth/login' => Http::response(['token' => 'tok']),
        'umami.test/api/websites/site-1/stats*' => Http::response(['visitors' => 12, 'pageviews' => 40, 'visits' => 15, 'totaltime' => 900]),
    ]);

    $umami = app(Umami::class);

    expect($umami->stats('site-1', period()))->toMatchArray(['visitors' => 12, 'pageviews' => 40]);
    expect($umami->stats('site-1', period()))->toMatchArray(['visitors' => 12]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/stats')
        && $request->hasHeader('Authorization', 'Bearer tok')
        && $request['startAt'] === period()->start->getTimestampMs());
});

it('fills missing days in the series with zero', function () {
    Http::fake([
        'umami.test/api/auth/login' => Http::response(['token' => 'tok']),
        'umami.test/api/websites/site-1/pageviews*' => Http::response([
            'pageviews' => [['x' => '2026-12-08 00:00:00', 'y' => 7]],
            'sessions' => [['x' => '2026-12-08 00:00:00', 'y' => 3]],
        ]),
    ]);

    expect(app(Umami::class)->series('site-1', period()))->toBe([
        '2026-12-07' => ['visitors' => 0, 'pageviews' => 0],
        '2026-12-08' => ['visitors' => 3, 'pageviews' => 7],
        '2026-12-09' => ['visitors' => 0, 'pageviews' => 0],
    ]);
});

it('maps metrics to labels and counts', function () {
    Http::fake([
        'umami.test/api/auth/login' => Http::response(['token' => 'tok']),
        'umami.test/api/websites/site-1/metrics*' => Http::response([['x' => '/nl', 'y' => 9], ['x' => '/', 'y' => 4]]),
    ]);

    expect(app(Umami::class)->metrics('site-1', period(), 'path'))->toBe([
        ['label' => '/nl', 'count' => 9],
        ['label' => '/', 'count' => 4],
    ]);
});

it('logs in again when the token expired', function () {
    Http::fake([
        'umami.test/api/auth/login' => Http::sequence()->push(['token' => 'old'])->push(['token' => 'new']),
        'umami.test/api/websites/site-1/stats*' => Http::sequence()->push([], 401)->push(['visitors' => 1]),
    ]);

    expect(app(Umami::class)->stats('site-1', period()))->toBe(['visitors' => 1]);
});

it('returns null and does not hammer Umami when it is down', function () {
    Http::fake(fn () => throw new ConnectionException('down'));

    $umami = app(Umami::class);

    expect($umami->stats('site-1', period()))->toBeNull();
    expect($umami->stats('site-1', period()))->toBeNull();

    Http::assertSentCount(0);
});

it('returns null on an error response', function () {
    Http::fake([
        'umami.test/api/auth/login' => Http::response(['token' => 'tok']),
        'umami.test/api/websites/*' => Http::response(['error' => 'x'], 500),
    ]);

    expect(app(Umami::class)->metrics('site-1', period(), 'path'))->toBeNull();
});

it('does nothing when it is not configured', function () {
    config(['insights.enabled' => false]);
    Http::fake();

    expect(app(Umami::class)->stats('site-1', period()))->toBeNull();
    Http::assertNothingSent();
});
