<?php

namespace Ten50\Insights;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

final class Period
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly int $days,
    ) {}

    public static function lastDays(int $days, ?string $timezone = null, ?CarbonImmutable $now = null): self
    {
        $timezone ??= config('insights.timezone', 'Europe/Amsterdam');
        $now = ($now ?? CarbonImmutable::now())->setTimezone($timezone);

        return new self($now->subDays($days - 1)->startOfDay(), $now, $days);
    }

    public function previous(): self
    {
        return new self($this->start->subDays($this->days), $this->start->subMicrosecond(), $this->days);
    }

    public function query(): array
    {
        return [
            'startAt' => $this->start->getTimestampMs(),
            'endAt' => $this->end->getTimestampMs(),
        ];
    }

    public function dates(): array
    {
        return collect(CarbonPeriod::create($this->start->startOfDay(), '1 day', $this->end->startOfDay()))
            ->map(fn ($date) => $date->format('Y-m-d'))
            ->all();
    }
}
