<?php

namespace App\Telegram;

use Illuminate\Support\Facades\Http;

class TelegramClient
{
    /**
     * Call a Telegram Bot API method and return the decoded response.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function call(string $method, array $params = [], int $timeout = 30): array
    {
        $token = (string) config('telegram.token');

        if ($token === '') {
            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN is not set'];
        }

        $response = Http::timeout($timeout)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $params);

        return (array) $response->json();
    }

    /**
     * Send an HTML message to a chat, with a link preview of the given url when one is passed.
     *
     * @return array<string, mixed>
     */
    public function sendMessage(string|int $chat, string $html, ?string $previewUrl = null): array
    {
        $params = [
            'chat_id' => $chat,
            'text' => $html,
            'parse_mode' => 'HTML',
        ];

        $params['link_preview_options'] = $previewUrl
            ? ['is_disabled' => false, 'url' => $previewUrl, 'prefer_large_media' => true, 'show_above_text' => false]
            : ['is_disabled' => true];

        return $this->call('sendMessage', $params);
    }
}
