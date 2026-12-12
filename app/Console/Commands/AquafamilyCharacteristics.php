<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use XMLReader;

class AquafamilyCharacteristics extends Command
{
    /**
     * The name and signature of the command.
     *
     * @var string
     */
    protected $signature = 'aquafamily:characteristics {--dry}';

    /**
     * The description of the command.
     *
     * @var string
     */
    protected $description = 'Fill the country and warranty characteristics of imported products from the feed';

    /**
     * Attribute definitions keyed by code: Ukrainian name, Russian name and feed source.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    protected const ATTRIBUTES = [
        'country_of_origin' => ['Країна виробник', 'Страна производитель'],
        'warranty' => ['Гарантія', 'Гарантия'],
    ];

    /**
     * Run the command. Safe to run again: existing values are updated in place.
     */
    public function handle(): int
    {
        $ids = [];
        $position = 90;

        foreach (self::ATTRIBUTES as $code => $names) {
            $ids[$code] = $this->ensureAttribute($code, $names, $position += 10);
        }

        $linked = DB::table('aquafamily_products')->pluck('product_id', 'sku');
        $rows = [];
        $path = tempnam(sys_get_temp_dir(), 'aqf');

        file_put_contents($path, Http::timeout(120)->get(config('aquafamily.feed_url'))->body());

        $reader = new XMLReader;
        $reader->open($path);

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'offer') {
                continue;
            }

            $node = simplexml_load_string($reader->readOuterXml());
            $productId = $linked[trim((string) $node->sku)] ?? null;

            if (! $productId) {
                continue;
            }

            $values = ['country_of_origin' => trim((string) $node->country), 'warranty' => ''];

            foreach ($node->param as $param) {
                if (trim((string) $param['name']) === 'Гарантія') {
                    $values['warranty'] = trim((string) $param);
                }
            }

            foreach ($values as $code => $value) {
                if ($value !== '') {
                    $rows[] = ['product_id' => $productId, 'attribute_id' => $ids[$code], 'value' => $value];
                }
            }
        }

        $reader->close();
        @unlink($path);

        $this->info(count($rows).' values');

        if ($this->option('dry')) {
            return self::SUCCESS;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('product_attribute_values')->upsert(
                array_map(fn ($row) => [
                    'locale' => null,
                    'channel' => null,
                    'text_value' => $row['value'],
                    'product_id' => $row['product_id'],
                    'attribute_id' => $row['attribute_id'],
                    'unique_id' => $row['product_id'].'|'.$row['attribute_id'],
                ], $chunk),
                ['unique_id'],
                ['text_value'],
            );
        }

        $this->info('Done');

        return self::SUCCESS;
    }

    /**
     * Create a text attribute shown on the product page when it does not exist yet.
     *
     * @param  array{0: string, 1: string}  $names
     */
    protected function ensureAttribute(string $code, array $names, int $position): int
    {
        $existing = DB::table('attributes')->where('code', $code)->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $id = DB::table('attributes')->insertGetId([
            'code' => $code,
            'admin_name' => $names[0],
            'type' => 'text',
            'position' => $position,
            'is_required' => 0,
            'is_unique' => 0,
            'is_filterable' => 0,
            'is_comparable' => 1,
            'is_configurable' => 0,
            'is_user_defined' => 1,
            'is_visible_on_front' => 1,
            'value_per_locale' => 0,
            'value_per_channel' => 0,
            'enable_wysiwyg' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['uk' => 0, 'ru' => 1] as $locale => $index) {
            DB::table('attribute_translations')->insert(['attribute_id' => $id, 'locale' => $locale, 'name' => $names[$index]]);
        }

        DB::table('attribute_group_mappings')->insert(['attribute_id' => $id, 'attribute_group_id' => 1, 'position' => $position]);

        return $id;
    }
}
