<?php

namespace Ten50\Insights\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Ten50\Insights\Period;
use Ten50\Insights\Widgets\Concerns\InteractsWithInsights;

class InsightsOverview extends StatsOverviewWidget
{
    use InteractsWithInsights;

    protected static ?int $sort = -40;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Bezoekers op de website';

    protected function getDescription(): ?string
    {
        return $this->periodLabel().', vergeleken met de '.$this->insights()->getDays().' dagen daarvoor.';
    }

    protected function getStats(): array
    {
        $period = $this->period();
        $current = $this->umami()->stats($this->websiteId(), $period);
        $previous = $this->umami()->stats($this->websiteId(), $period->previous());

        if ($current === null) {
            return [Stat::make('Statistieken', 'Even niet beschikbaar')->description('Probeer het over een paar minuten opnieuw.')];
        }

        $series = $this->umami()->series($this->websiteId(), $period) ?? [];
        $visits = (int) ($current['visits'] ?? 0);
        $previousVisits = (int) ($previous['visits'] ?? 0);

        $stats = [
            $this->stat('Bezoekers', (int) ($current['visitors'] ?? 0), $previous['visitors'] ?? null)
                ->chart(array_values(array_column($series, 'visitors'))),
            $this->stat('Paginaweergaven', (int) ($current['pageviews'] ?? 0), $previous['pageviews'] ?? null)
                ->chart(array_values(array_column($series, 'pageviews'))),
            $this->stat(
                'Gemiddelde bezoektijd',
                $visits > 0 ? (int) round(($current['totaltime'] ?? 0) / $visits) : 0,
                $previous !== null && $previousVisits > 0 ? (int) round(($previous['totaltime'] ?? 0) / $previousVisits) : null,
                fn (int $seconds) => self::duration($seconds),
            ),
        ];

        if ($this->insights()->getEvents() !== []) {
            $stats[] = $this->stat('Acties', $this->actions($period), $previous === null ? null : $this->actions($period->previous()));
        }

        return $stats;
    }

    private function stat(string $label, int $value, int|float|null $previous, ?callable $format = null): Stat
    {
        $stat = Stat::make($label, $format ? $format($value) : self::number($value));

        if ($previous === null) {
            return $stat;
        }

        if ((int) $previous === 0) {
            return $value > 0 ? $stat->description('Vorige periode: 0') : $stat;
        }

        $change = (int) round(($value - $previous) / $previous * 100);

        return $stat
            ->description(($change > 0 ? '+' : '').$change.'% t.o.v. vorige periode')
            ->descriptionIcon($change >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->color($change > 0 ? 'success' : ($change < 0 ? 'danger' : 'gray'));
    }

    private function actions(Period $period): int
    {
        $rows = $this->umami()->metrics($this->websiteId(), $period, 'event', 100) ?? [];
        $events = array_keys($this->insights()->getEvents());

        return (int) collect($rows)->whereIn('label', $events)->sum('count');
    }

    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.' s';
        }

        return intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).' s';
    }
}
