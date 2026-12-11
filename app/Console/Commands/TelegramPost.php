<?php

namespace App\Console\Commands;

use App\Telegram\PostBuilder;
use App\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramPost extends Command
{
    /**
     * The name and signature of the command.
     *
     * @var string
     */
    protected $signature = 'telegram:post {--count=1 : How many posts to send} {--key= : Send the post with this key} {--dry : Only print the post, send nothing}';

    /**
     * The description of the command.
     *
     * @var string
     */
    protected $description = 'Send the next unsent post from resources/telegram/posts.php to the Telegram channel';

    /**
     * Run the command.
     */
    public function handle(PostBuilder $builder, TelegramClient $client): int
    {
        $posts = require resource_path('telegram/posts.php');

        $stateFile = storage_path('app/telegram/sent.json');

        $sent = is_file($stateFile) ? (array) json_decode((string) file_get_contents($stateFile), true) : [];

        $queue = array_values(array_filter(
            $posts,
            fn ($post) => $this->option('key') ? $post['key'] === $this->option('key') : ! in_array($post['key'], $sent, true)
        ));

        if ($queue === []) {
            $this->warn('No unsent posts left. Add more to resources/telegram/posts.php.');

            return self::SUCCESS;
        }

        foreach (array_slice($queue, 0, max(1, (int) $this->option('count'))) as $post) {
            $built = $builder->build($post);

            if ($this->option('dry')) {
                $this->line('--- '.$post['key'].' ---');
                $this->line(strip_tags($built['text']));
                $this->line('preview: '.($built['preview'] ?? '-'));

                continue;
            }

            $channel = config('telegram.channel');

            if (! $channel) {
                $this->error('TELEGRAM_CHANNEL is not set in .env');

                return self::FAILURE;
            }

            $result = $client->sendMessage($channel, $built['text'], $built['preview']);

            if (empty($result['ok'])) {
                $this->error('Telegram refused: '.($result['description'] ?? 'unknown error'));

                return self::FAILURE;
            }

            if (! $this->option('key')) {
                $sent[] = $post['key'];

                @mkdir(dirname($stateFile), 0775, true);

                file_put_contents($stateFile, json_encode($sent, JSON_PRETTY_PRINT));
            }

            $this->info('Sent: '.$post['key']);
        }

        return self::SUCCESS;
    }
}
