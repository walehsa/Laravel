<?php

namespace App\Console\Commands;

use App\Services\AquafamilySpecs;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Product\Repositories\ProductImageRepository;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;
use XMLReader;

class AquafamilySync extends Command
{
    /**
     * The name and signature of the command.
     *
     * @var string
     */
    protected $signature = 'aquafamily:sync {--create : Also create products that are not in the shop yet} {--only=* : Limit --create to these feed category ids} {--limit=0 : Create at most this many new products} {--dry : Change nothing, only report}';

    /**
     * The description of the command.
     *
     * @var string
     */
    protected $description = 'Update price and availability of the shop products from the Aquafamily XML feed';

    /**
     * The availability option ids of the "availability" attribute.
     *
     * @var array<string, int>
     */
    protected const AVAILABILITY = ['in_stock' => 57, 'out_of_stock' => 59];

    /**
     * Run the command.
     */
    public function handle(ProductRepository $products, ProductImageRepository $images): int
    {
        try {
            $offers = $this->readFeed();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $map = config('aquafamily.category_map');

        $wanted = array_filter($offers, fn ($offer) => isset($map[$offer['category']]));

        $stateFile = storage_path('app/aquafamily/state.json');

        $previous = is_file($stateFile) ? (int) (json_decode((string) file_get_contents($stateFile), true)['wanted'] ?? 0) : 0;

        if ($previous > 0 && count($wanted) < $previous * config('aquafamily.min_feed_ratio')) {
            $this->error('Feed has far fewer products than last time ('.count($wanted).' vs '.$previous.'). Skipping this run.');

            return self::FAILURE;
        }

        $this->info('Feed: '.count($offers).' offers, '.count($wanted).' in chosen categories.');

        $bySku = DB::table('products')->pluck('id', 'sku')->all();

        $linked = DB::table('aquafamily_products')->pluck('product_id', 'sku')->all();

        $stats = ['updated' => 0, 'created' => 0, 'hidden' => 0, 'failed' => 0];

        $only = array_map('intval', (array) $this->option('only'));

        $limit = (int) $this->option('limit');

        foreach ($wanted as $sku => $offer) {
            $sku = (string) $sku;

            try {
                if (isset($bySku[$sku]) && ! ($this->option('create') && ! isset($linked[$sku]))) {
                    if (! $this->option('dry')) {
                        $this->updateStock($products, (int) $bySku[$sku], $offer);
                    }

                    $stats['updated']++;

                    continue;
                }

                $isCandidate = $this->option('create')
                    && (isset($bySku[$sku]) || $only === [] || in_array($offer['category'], $only, true))
                    && ($limit === 0 || $stats['created'] < $limit);

                if (! $isCandidate) {
                    continue;
                }

                if (! $this->option('dry')) {
                    $this->createProduct($products, $images, $sku, $offer, $bySku[$sku] ?? null);
                }

                $stats['created']++;
            } catch (\Throwable $e) {
                $stats['failed']++;

                $this->warn("SKU $sku: ".$e->getMessage());
            }
        }

        foreach (DB::table('aquafamily_products')->get() as $link) {
            if (isset($offers[$link->sku])) {
                continue;
            }

            if (! $this->option('dry')) {
                $this->hideProduct($products, (int) $link->product_id);
            }

            $stats['hidden']++;
        }

        if (! $this->option('dry')) {
            if (! is_dir(dirname($stateFile))) {
                mkdir(dirname($stateFile), 0777, true);
            }

            file_put_contents($stateFile, json_encode(['wanted' => count($wanted), 'at' => now()->toIso8601String()]));
        }

        $this->info(json_encode($stats));

        return self::SUCCESS;
    }

    /**
     * Download the feed and read every offer into an array keyed by SKU.
     *
     * @return array<string, array>
     *
     * @throws RuntimeException
     */
    protected function readFeed(): array
    {
        $response = Http::timeout(180)->get(config('aquafamily.feed_url'));

        if (! $response->successful() || strlen($response->body()) < 1000000) {
            throw new RuntimeException('Feed did not download correctly. Skipping this run.');
        }

        $reader = new XMLReader;

        $reader->XML($response->body());

        $offers = [];

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'offer') {
                continue;
            }

            $node = simplexml_load_string($reader->readOuterXml());

            $sku = trim((string) $node->sku);

            if ($sku === '') {
                continue;
            }

            $price = (float) $node->price;

            $sale = (float) $node->sale_price;

            $offers[$sku] = [
                'category' => (int) $node->categoryId,
                'available' => ((string) $node['available']) === 'true' && (int) $node->is_reserved === 0,
                'price' => $price,
                'special_price' => ($sale > 0 && $sale < $price) ? $sale : null,
                'name' => trim((string) $node->name),
                'vendor' => trim((string) $node->vendor),
                'description' => (string) $node->description,
                'pictures' => array_map('strval', iterator_to_array($node->picture, false)),
            ];
        }

        if (count($offers) < 1000) {
            throw new RuntimeException('Feed has too few offers. Skipping this run.');
        }

        return $offers;
    }

    /**
     * Find or create the brand option for a feed vendor name and return its id.
     */
    protected function brandOptionId(string $vendor): ?int
    {
        $vendor = trim($vendor);

        if ($vendor === '') {
            return null;
        }

        $existing = DB::table('attribute_options')
            ->where('attribute_id', 25)
            ->whereRaw('lower(admin_name) = ?', [mb_strtolower($vendor)])
            ->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $id = DB::table('attribute_options')->insertGetId([
            'attribute_id' => 25,
            'admin_name' => $vendor,
            'sort_order' => (int) DB::table('attribute_options')->where('attribute_id', 25)->max('sort_order') + 1,
        ]);

        foreach (['uk', 'ru'] as $locale) {
            DB::table('attribute_option_translations')->insert(['attribute_option_id' => $id, 'locale' => $locale, 'label' => $vendor]);
        }

        return $id;
    }

    /**
     * Update price, availability and stock of an existing product and link it to the feed.
     */
    protected function updateStock(ProductRepository $products, int $productId, array $offer): void
    {
        $data = [
            'price' => $offer['price'],
            'special_price' => $offer['special_price'],
            'availability' => $offer['available'] ? self::AVAILABILITY['in_stock'] : self::AVAILABILITY['out_of_stock'],
            'status' => 1,
            'channel' => 'default',
            'locale' => 'uk',
            'inventories' => [1 => $offer['available'] ? config('aquafamily.stock_qty') : 0],
        ];

        $codes = ['price', 'special_price', 'availability', 'status'];

        $hasBrand = DB::table('product_attribute_values')->where('product_id', $productId)->where('attribute_id', 25)->whereNotNull('integer_value')->exists();

        if (! $hasBrand && ($brand = $this->brandOptionId($offer['vendor'] ?? ''))) {
            $data['brand'] = $brand;

            $codes[] = 'brand';
        }

        $specs = app(AquafamilySpecs::class)->valuesFor($offer['category'], $offer['description']);

        $product = $products->update($data + $specs, $productId, array_merge($codes, array_keys($specs)));

        app(ProductInventoryRepository::class)->saveInventories($data, $product);

        $this->link($productId, $product->sku);

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * Hide a product that disappeared from the feed. It is never deleted.
     */
    protected function hideProduct(ProductRepository $products, int $productId): void
    {
        $data = [
            'status' => 0,
            'availability' => self::AVAILABILITY['out_of_stock'],
            'channel' => 'default',
            'locale' => 'uk',
            'inventories' => [1 => 0],
        ];

        $product = $products->update($data, $productId, ['status', 'availability']);

        app(ProductInventoryRepository::class)->saveInventories($data, $product);

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * Create a new product from a feed offer, with its category, text and photos.
     */
    protected function createProduct(ProductRepository $products, ProductImageRepository $images, string $sku, array $offer, ?int $existingId = null): void
    {
        $product = $existingId
            ? $products->find($existingId)
            : $products->create([
                'type' => 'simple',
                'attribute_family_id' => 1,
                'sku' => $sku,
            ]);

        $description = trim(preg_replace('/<\/?a\b[^>]*>/i', '', $offer['description']));

        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($description)));

        $short = '<p>'.e(Str::limit($plain !== '' ? $plain : $offer['name'], 250)).'</p>';

        $common = [
            'sku' => $sku,
            'name' => $offer['name'],
            'url_key' => Str::slug($offer['name']).'-'.$sku,
            'short_description' => $short,
            'description' => $description !== '' ? $description : $short,
            'price' => $offer['price'],
            'special_price' => $offer['special_price'],
            'weight' => '1',
            'status' => 1,
            'visible_individually' => 1,
            'guest_checkout' => 1,
            'manage_stock' => 1,
            'new' => 0,
            'featured' => 0,
            'availability' => $offer['available'] ? self::AVAILABILITY['in_stock'] : self::AVAILABILITY['out_of_stock'],
            'brand' => $this->brandOptionId($offer['vendor'] ?? ''),
            ...app(AquafamilySpecs::class)->valuesFor($offer['category'], $offer['description']),
            'channel' => 'default',
            'channels' => [1],
            'categories' => config('aquafamily.category_map')[$offer['category']],
            'inventories' => [1 => $offer['available'] ? config('aquafamily.stock_qty') : 0],
        ];

        Event::dispatch('catalog.product.update.before', $product->id);

        $products->update($common + ['locale' => 'uk'], $product->id);

        $products->update($common + ['locale' => 'ru'], $product->id, ['name', 'url_key', 'short_description', 'description']);

        $this->storePhotos($images, $product->id, $offer['pictures']);

        $this->link($product->id, $sku);

        Event::dispatch('catalog.product.update.after', $products->find($product->id));
    }

    /**
     * Download the first photos of a product into the public disk and register them.
     */
    protected function storePhotos(ProductImageRepository $images, int $productId, array $pictures): void
    {
        if (DB::table('product_images')->where('product_id', $productId)->exists()) {
            return;
        }

        $position = 1;

        $pictures = array_values(array_filter(array_unique($pictures), fn ($url) => str_starts_with($url, 'http')));

        foreach (array_slice($pictures, 0, config('aquafamily.images_per_product')) as $url) {
            $response = Http::timeout(60)->get($url);

            if (! $response->successful() || $response->body() === '') {
                continue;
            }

            $path = 'products/'.$productId.'/'.Str::slug(pathinfo($url, PATHINFO_FILENAME)).'.'.(pathinfo($url, PATHINFO_EXTENSION) ?: 'jpg');

            Storage::put($path, $response->body());

            $images->create(['type' => 'images', 'path' => $path, 'product_id' => $productId, 'position' => $position++]);
        }
    }

    /**
     * Remember that a product is kept in sync with the feed.
     */
    protected function link(int $productId, string $sku): void
    {
        DB::table('aquafamily_products')->updateOrInsert(
            ['product_id' => $productId],
            ['sku' => $sku, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
