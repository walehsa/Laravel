<?php

namespace App\Telegram;

use Illuminate\Support\Facades\DB;

class PostBuilder
{
    /**
     * Build the Telegram HTML text of a post and the url its link preview should show.
     *
     * @param  array<string, mixed>  $post
     * @return array{text: string, preview: ?string}
     */
    public function build(array $post): array
    {
        $site = (string) config('telegram.site_url');

        $text = '<b>'.e($post['title'])."</b>\n\n".$post['text'];

        $preview = null;

        $rows = $this->products($post['products'] ?? []);

        if ($rows !== []) {
            $text .= "\n\n<b>Що знадобиться:</b>";

            foreach ($rows as $row) {
                $url = $site.'/'.$row->url_key.'?utm_source=telegram&utm_medium=channel&utm_campaign='.$post['key'];

                $preview ??= $url;

                $text .= "\n▫️ <a href=\"".e($url).'">'.e($row->name).'</a> — '.number_format((float) $row->price, 0, ',', ' ').' ₴';
            }
        }

        foreach ($post['links'] ?? [] as [$label, $path]) {
            $text .= "\n\n👉 <a href=\"".e($site.$path).'">'.e($label).'</a>';
        }

        if (! empty($post['tags'])) {
            $text .= "\n\n".$post['tags'];
        }

        return ['text' => $text, 'preview' => $preview];
    }

    /**
     * Read the current name, price and url key of the given products from the shop.
     *
     * @param  array<int, int>  $ids
     * @return array<int, object>
     */
    protected function products(array $ids): array
    {
        $found = [];

        foreach ($ids as $id) {
            $row = DB::table('product_flat')
                ->where('product_id', $id)
                ->where('locale', 'uk')
                ->where('status', 1)
                ->first(['name', 'price', 'url_key']);

            if ($row) {
                $found[] = $row;
            }
        }

        return $found;
    }
}
