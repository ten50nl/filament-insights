<?php

namespace Ten50\Insights\Widgets;

use Filament\Widgets\Widget;
use Ten50\Insights\Widgets\Concerns\InteractsWithInsights;

abstract class TopList extends Widget
{
    use InteractsWithInsights;

    protected string $view = 'insights::widgets.top-list';

    abstract public function heading(): string;

    abstract protected function rows(): ?array;

    public function emptyText(): string
    {
        return 'Nog niets gemeten in deze periode.';
    }

    public function columnLabel(): string
    {
        return 'Bezoekers';
    }

    protected function getViewData(): array
    {
        $rows = $this->rows();
        $max = max(1, (int) collect($rows ?? [])->max('count'));

        return [
            'heading' => $this->heading(),
            'description' => $this->periodLabel(),
            'column' => $this->columnLabel(),
            'empty' => $this->emptyText(),
            'failed' => $rows === null,
            'rows' => collect($rows ?? [])->map(fn (array $row) => $row + [
                'share' => (int) round($row['count'] / $max * 100),
                'formatted' => self::number($row['count']),
            ])->all(),
        ];
    }
}
