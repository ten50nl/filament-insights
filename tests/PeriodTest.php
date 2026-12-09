<?php

use Carbon\CarbonImmutable;
use Ten50\Insights\Period;

it('covers whole days up to now in the given timezone', function () {
    $period = Period::lastDays(30, 'Europe/Amsterdam', CarbonImmutable::parse('2026-12-09 14:00', 'Europe/Amsterdam'));

    expect($period->start->toDateTimeString())->toBe('2026-11-10 00:00:00')
        ->and($period->dates())->toHaveCount(30)
        ->and($period->dates()[29])->toBe('2026-12-09');
});

it('has a previous period of the same length just before it', function () {
    $previous = Period::lastDays(7, 'Europe/Amsterdam', CarbonImmutable::parse('2026-12-09 14:00', 'Europe/Amsterdam'))->previous();

    expect($previous->start->toDateTimeString())->toBe('2026-11-26 00:00:00')
        ->and($previous->end->format('Y-m-d H:i:s'))->toBe('2026-12-02 23:59:59')
        ->and($previous->dates())->toHaveCount(7);
});
