<?php

namespace App\Console\Commands;

use App\Telegram\Faq;
use App\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramListen extends Command
{
    /**
     * The name and signature of the command.
     *
     * @var string
     */
    protected $signature = 'telegram:listen';

    /**
     * The description of the command.
     *
     * @var string
     */
    protected $description = 'Answer questions sent to the Telegram bot from the ready answers, and pass unknown ones to the admin';

    /**
     * Run the command, polling Telegram until it is stopped.
     */
    public function handle(TelegramClient $client, Faq $faq): int
    {
        if (! config('telegram.token')) {
            $this->error('TELEGRAM_BOT_TOKEN is not set in .env');

            return self::FAILURE;
        }

        $this->info('Bot is listening. Press Ctrl+C to stop.');

        $offset = 0;

        while (true) {
            $updates = $client->call('getUpdates', ['offset' => $offset, 'timeout' => 25, 'allowed_updates' => ['message']], 40);

            if (empty($updates['ok'])) {
                sleep(5);

                continue;
            }

            foreach ($updates['result'] as $update) {
                $offset = $update['update_id'] + 1;

                $message = $update['message'] ?? null;

                if (! $message || empty($message['text'])) {
                    continue;
                }

                $this->reply($client, $faq, $message);
            }
        }
    }

    /**
     * Reply to one message: greeting, a ready answer, or hand it over to the admin.
     *
     * @param  array<string, mixed>  $message
     */
    protected function reply(TelegramClient $client, Faq $faq, array $message): void
    {
        $chat = $message['chat']['id'];

        $text = (string) $message['text'];

        $admin = config('telegram.admin_chat');

        if (($message['chat']['type'] ?? '') !== 'private' && ! str_contains($text, '@')) {
            return;
        }

        if (str_starts_with($text, '/start')) {
            $client->sendMessage($chat, e($faq->greeting()));

            return;
        }

        $answer = $faq->answer($text);

        if ($answer !== null) {
            $client->sendMessage($chat, e($answer));

            return;
        }

        $client->sendMessage($chat, 'Дякую за питання! Передав його менеджеру, відповімо найближчим часом. Або зателефонуйте: '.config('aquabass.phone'));

        if ($admin) {
            $from = trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? ''));

            $username = isset($message['from']['username']) ? ' @'.$message['from']['username'] : '';

            $client->sendMessage($admin, e("Нове питання від {$from}{$username}:\n\n{$text}"));
        }
    }
}
