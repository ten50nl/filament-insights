<?php

return [
    'enabled' => (bool) env('INSIGHTS_ENABLED', false),
    'url' => env('INSIGHTS_URL', 'http://127.0.0.1:3010'),
    'username' => env('INSIGHTS_USERNAME'),
    'password' => env('INSIGHTS_PASSWORD'),
    'website_id' => env('INSIGHTS_WEBSITE_ID'),
    'path' => env('INSIGHTS_PATH', '/_insights'),
    'timezone' => env('INSIGHTS_TIMEZONE', 'Europe/Amsterdam'),
    'cache_minutes' => (int) env('INSIGHTS_CACHE_MINUTES', 15),
    'timeout' => (int) env('INSIGHTS_TIMEOUT', 5),
];
