<?php

namespace Ten50\Insights\Widgets;

use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Ten50\Insights\Widgets\Concerns\InteractsWithInsights;

class VisitorsChart extends ChartWidget
{
    use InteractsWithInsights;

    protected static ?int $sort = -39;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Bezoekers per dag';

    protected ?string $maxHeight = '260px';

    public function getDescription(): ?string
    {
        return $this->umami()->series($this->websiteId(), $this->period()) === null
            ? 'Even niet beschikbaar, probeer het over een paar minuten opnieuw.'
            : $this->periodLabel();
    }

    protected function getData(): array
    {
        $series = $this->umami()->series($this->websiteId(), $this->period()) ?? [];
        $labels = array_map(fn (string $day) => CarbonImmutable::parse($day)->locale('nl')->translatedFormat('j M'), array_keys($series));

        return [
            'datasets' => [
                [
                    'label' => 'Bezoekers',
                    'data' => array_values(array_column($series, 'visitors')),
                    'tension' => 0.3,
                    'fill' => true,
                ],
                [
                    'label' => 'Paginaweergaven',
                    'data' => array_values(array_column($series, 'pageviews')),
                    'tension' => 0.3,
                    'borderColor' => '#9ca3af',
                    'backgroundColor' => 'rgba(156, 163, 175, 0.1)',
                    'borderDash' => [4, 4],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
        ];
    }
}
