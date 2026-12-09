<?php

namespace Ten50\Insights\Widgets;

class TopPages extends TopList
{
    protected static ?int $sort = -38;

    public function heading(): string
    {
        return 'Populairste pagina\'s';
    }

    public function columnLabel(): string
    {
        return 'Weergaven';
    }

    protected function rows(): ?array
    {
        $rows = $this->umami()->metrics($this->websiteId(), $this->period(), 'path', 10);

        return $rows === null ? null : array_map(fn (array $row) => ['label' => self::pageLabel($row['label'])] + $row, $rows);
    }

    public static function pageLabel(string $path): string
    {
        $path = rawurldecode($path);

        return in_array($path, ['', '/'], true) ? 'Homepage' : $path;
    }
}
