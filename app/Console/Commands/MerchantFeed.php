<?php

namespace App\Console\Commands;

use App\Support\CategoryTiles;
use App\Support\ProductSeo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use XMLWriter;

class MerchantFeed extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'feed:merchant {--path=feeds/merchant.xml : Path inside storage/app/public}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Build the Google Merchant Center product feed (RSS 2.0 with g: fields)';

    /**
     * Write the feed file and print a short report.
     */
    public function handle(): int
    {
        $base = rtrim(config('app.url'), '/');

        $target = storage_path('app/public/'.ltrim($this->option('path'), '/'));

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }

        $xml = new XMLWriter;
        $xml->openUri($target);
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
        $xml->startElement('channel');
        $xml->writeElement('title', ProductSeo::STORE);
        $xml->writeElement('link', $base);
        $xml->writeElement('description', 'Товари для басейнів та автономної каналізації');

        $count = 0;
        $skipped = ['no_price' => 0, 'no_image' => 0];

        DB::table('product_flat as f')
            ->join('product_price_indices as p', fn ($j) => $j->on('p.product_id', '=', 'f.product_id')->where('p.customer_group_id', 1))
            ->where('f.locale', 'uk')
            ->where('f.status', 1)
            ->where('f.visible_individually', 1)
            ->orderBy('f.product_id')
            ->select('f.product_id', 'f.sku', 'f.name', 'f.url_key', 'f.description', 'f.short_description', 'p.min_price', 'p.regular_min_price')
            ->chunk(500, function ($rows) use ($xml, $base, &$count, &$skipped) {
                foreach ($rows as $row) {
                    $price = (float) $row->min_price;

                    if ($price <= 0) {
                        $skipped['no_price']++;

                        continue;
                    }

                    $images = DB::table('product_images')->where('product_id', $row->product_id)->orderBy('position')->pluck('path')->all();

                    if (! $images) {
                        $skipped['no_image']++;

                        continue;
                    }

                    $regular = (float) $row->regular_min_price;

                    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) ($row->description ?: $row->short_description)))));

                    $chain = CategoryTiles::productChain((int) $row->product_id);

                    $availability = ProductSeo::schemaAvailability((int) $row->product_id);

                    $xml->startElement('item');
                    $xml->writeElement('g:id', (string) $row->sku);
                    $xml->writeElement('g:title', Str::limit(trim($row->name), 150, ''));
                    $xml->writeElement('g:description', Str::limit($text !== '' ? $text : trim($row->name), 5000, ''));
                    $xml->writeElement('g:link', $base.'/'.$row->url_key);
                    $xml->writeElement('g:image_link', $base.'/cache/original/'.$images[0]);

                    foreach (array_slice($images, 1, 9) as $extra) {
                        $xml->writeElement('g:additional_image_link', $base.'/cache/original/'.$extra);
                    }

                    $xml->writeElement('g:availability', match (true) {
                        str_contains($availability, 'OutOfStock') => 'out_of_stock',
                        str_contains($availability, 'BackOrder') => 'backorder',
                        default => 'in_stock',
                    });
                    $xml->writeElement('g:price', number_format(max($regular, $price), 2, '.', '').' UAH');

                    if ($regular > $price) {
                        $xml->writeElement('g:sale_price', number_format($price, 2, '.', '').' UAH');
                    }

                    $xml->writeElement('g:condition', 'new');

                    if ($brand = ProductSeo::brand((int) $row->product_id)) {
                        $xml->writeElement('g:brand', $brand);
                    }

                    $xml->writeElement('g:identifier_exists', 'no');

                    if ($chain) {
                        $xml->writeElement('g:product_type', implode(' > ', array_column($chain, 'name')));
                    }

                    $xml->endElement();

                    $count++;
                }
            });

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        $xml->flush();

        $this->info("Feed written: {$target}");
        $this->info("Items: {$count}; skipped without price: {$skipped['no_price']}; without image: {$skipped['no_image']}");

        return self::SUCCESS;
    }
}
