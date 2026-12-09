<?php

namespace Ten50\Insights;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class Umami
{
    private const FAILED = '__insights_failed__';

    public function configured(): bool
    {
        return (bool) config('insights.enabled')
            && filled(config('insights.url'))
            && filled(config('insights.username'))
            && filled(config('insights.password'));
    }

    public function stats(string $websiteId, Period $period): ?array
    {
        return $this->get("/websites/{$websiteId}/stats", $period->query());
    }

    public function series(string $websiteId, Period $period): ?array
    {
        $data = $this->get("/websites/{$websiteId}/pageviews", $period->query() + [
            'unit' => 'day',
            'timezone' => $period->start->getTimezone()->getName(),
        ]);

        if ($data === null) {
            return null;
        }

        $days = array_fill_keys($period->dates(), ['visitors' => 0, 'pageviews' => 0]);

        foreach (['sessions' => 'visitors', 'pageviews' => 'pageviews'] as $source => $target) {
            foreach ($data[$source] ?? [] as $point) {
                $day = substr((string) ($point['x'] ?? ''), 0, 10);

                if (isset($days[$day])) {
                    $days[$day][$target] = (int) ($point['y'] ?? 0);
                }
            }
        }

        return $days;
    }

    public function metrics(string $websiteId, Period $period, string $type, int $limit = 10): ?array
    {
        $rows = $this->get("/websites/{$websiteId}/metrics", $period->query() + ['type' => $type, 'limit' => $limit]);

        if ($rows === null) {
            return null;
        }

        return collect($rows)
            ->map(fn ($row) => ['label' => (string) ($row['x'] ?? ''), 'count' => (int) ($row['y'] ?? 0)])
            ->values()
            ->all();
    }

    protected function get(string $path, array $query): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        $key = 'insights:'.md5($path.'?'.http_build_query($query));
        $cached = Cache::get($key);

        if ($cached === self::FAILED) {
            return null;
        }

        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->fetch($path, $query);

        if ($data === null) {
            Cache::put($key, self::FAILED, now()->addMinute());

            return null;
        }

        Cache::put($key, $data, now()->addMinutes(max(1, (int) config('insights.cache_minutes', 15))));

        return $data;
    }

    protected function fetch(string $path, array $query, bool $retry = true): ?array
    {
        $token = $this->token();

        if ($token === null) {
            return null;
        }

        try {
            $response = $this->client()->withToken($token)->get($this->url($path), $query);
        } catch (ConnectionException $e) {
            Log::warning('Insights: Umami niet bereikbaar: '.$e->getMessage());

            return null;
        }

        if ($response->status() === 401 && $retry) {
            Cache::forget($this->tokenKey());

            return $this->fetch($path, $query, false);
        }

        return $this->json($response, $path);
    }

    protected function token(): ?string
    {
        $token = Cache::get($this->tokenKey());

        if (is_string($token)) {
            return $token;
        }

        try {
            $response = $this->client()->post($this->url('/auth/login'), [
                'username' => config('insights.username'),
                'password' => config('insights.password'),
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Insights: Umami niet bereikbaar: '.$e->getMessage());

            return null;
        }

        $token = $this->json($response, '/auth/login')['token'] ?? null;

        if (is_string($token)) {
            Cache::put($this->tokenKey(), $token, now()->addHours(6));
        }

        return is_string($token) ? $token : null;
    }

    private function json(Response $response, string $path): ?array
    {
        if (! $response->successful()) {
            Log::warning("Insights: Umami gaf {$response->status()} op {$path}");

            return null;
        }

        try {
            $data = $response->json();
        } catch (Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private function client()
    {
        return Http::acceptJson()->asJson()->timeout(max(1, (int) config('insights.timeout', 5)))->connectTimeout(2);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('insights.url'), '/').'/api'.$path;
    }

    private function tokenKey(): string
    {
        return 'insights:token:'.md5((string) config('insights.url').'|'.config('insights.username'));
    }
}
