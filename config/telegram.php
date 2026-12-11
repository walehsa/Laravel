<?php

return [
    'enabled' => (bool) env('TELEGRAM_ENABLED', false),

    'token' => env('TELEGRAM_BOT_TOKEN'),

    'channel' => env('TELEGRAM_CHANNEL'),

    'admin_chat' => env('TELEGRAM_ADMIN_CHAT'),

    'site_url' => rtrim((string) env('TELEGRAM_SITE_URL', env('APP_URL', 'http://localhost:8000')), '/'),

    'post_times' => ['10:00', '14:00', '19:00'],
];
