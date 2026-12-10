<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Product\Repositories\ProductRepository;

class PackVariantController extends Controller
{
    /**
     * Pack attribute codes a variant can differ by.
     *
     * @var array<int, string>
     */
    protected const PACK_CODES = ['pack_weight', 'pack_volume'];

    /**
     * Create a new controller instance.
     */
    public function __construct(protected ProductRepository $productRepository) {}

    /**
     * Add another pack size to the product as a separate product sharing its pack group.
     */
    public function store(int $id): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.create'), 401);

        $data = request()->validate([
            'pack' => ['required', 'regex:/^pack_(weight|volume):\d+$/'],
            'price' => ['required', 'numeric', 'min:0'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        [$packCode, $optionId] = explode(':', $data['pack']);

        $optionId = (int) $optionId;

        $source = DB::table('products')->where('id', $id)->first();

        if (! $source || $source->type !== 'simple' || $source->parent_id) {
            return response()->json(['message' => 'Різновид можна додати тільки до простого товару.'], 422);
        }

        $attributes = DB::table('attributes')->whereIn('code', [...self::PACK_CODES, 'size_group', 'name', 'url_key', 'price', 'status', 'sku', 'product_number'])->pluck('id', 'code');

        $optionOk = DB::table('attribute_options')->where('id', $optionId)->where('attribute_id', $attributes[$packCode])->exists();

        if (! $optionOk) {
            return response()->json(['message' => 'Такого фасування немає в списку.'], 422);
        }

        $group = $this->ensureGroup($id, $attributes['size_group']);

        $inGroup = DB::table('product_attribute_values')
            ->where('attribute_id', $attributes['size_group'])
            ->where('text_value', $group)
            ->pluck('product_id');

        $taken = DB::table('product_attribute_values')
            ->whereIn('product_id', $inGroup)
            ->where('attribute_id', $attributes[$packCode])
            ->where('integer_value', $optionId)
            ->exists();

        if ($taken) {
            return response()->json(['message' => 'Таке фасування в цій групі вже є.'], 422);
        }

        $oldOption = DB::table('product_attribute_values')
            ->where('product_id', $id)
            ->whereIn('attribute_id', [$attributes['pack_weight'], $attributes['pack_volume']])
            ->whereNotNull('integer_value')
            ->value('integer_value');

        $copy = $this->productRepository->copy($id);

        Event::dispatch('catalog.product.create.after', $copy);

        $this->fillCopy($id, $copy->id, $attributes, $packCode, $optionId, $oldOption, $data);

        $copy = $this->productRepository->find($copy->id);

        Event::dispatch('catalog.product.update.after', $copy);

        Event::dispatch('catalog.product.update.after', $this->productRepository->find($id));

        ResponseCache::clear();

        return response()->json([
            'message' => 'Різновид додано.',
            'edit_url' => route('admin.catalog.products.edit', $copy->id),
        ]);
    }

    /**
     * Make sure the source product belongs to a pack group and return the group code.
     */
    protected function ensureGroup(int $productId, int $groupAttributeId): string
    {
        $group = DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->where('attribute_id', $groupAttributeId)
            ->value('text_value');

        if (filled($group)) {
            return $group;
        }

        $name = (string) DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->where('attribute_id', DB::table('attributes')->where('code', 'name')->value('id'))
            ->where('locale', 'uk')
            ->value('text_value');

        $group = Str::limit(Str::slug($name, '-', 'uk') ?: 'group-'.$productId, 60, '').'-'.$productId;

        DB::table('product_attribute_values')->updateOrInsert(
            ['product_id' => $productId, 'attribute_id' => $groupAttributeId],
            ['text_value' => $group, 'unique_id' => $productId.'|'.$groupAttributeId],
        );

        return $group;
    }

    /**
     * Give the copy its own name, address, article, price, status and pack size.
     *
     * @param  array<string, int>  $attributes
     * @param  array<string, mixed>  $data
     */
    protected function fillCopy(int $sourceId, int $copyId, $attributes, string $packCode, int $optionId, ?int $oldOption, array $data): void
    {
        foreach (['uk', 'ru'] as $locale) {
            $oldLabel = $oldOption ? $this->label($oldOption, $locale) : null;

            $newLabel = $this->label($optionId, $locale);

            $row = DB::table('product_attribute_values')
                ->where('product_id', $copyId)
                ->where('attribute_id', $attributes['name'])
                ->where('locale', $locale)
                ->first();

            if (! $row) {
                continue;
            }

            $base = (string) DB::table('product_attribute_values')
                ->where('product_id', $sourceId)
                ->where('attribute_id', $attributes['name'])
                ->where('locale', $locale)
                ->value('text_value');

            $name = ($locale === 'uk' && filled($data['name'] ?? null))
                ? trim($data['name'])
                : $this->swapLabel($base, $oldLabel, $newLabel);

            DB::table('product_attribute_values')->where('id', $row->id)->update(['text_value' => $name]);

            $slug = Str::slug($name, '-', $locale) ?: 'product-'.$copyId;

            $slug = DB::table('product_attribute_values')
                ->where('attribute_id', $attributes['url_key'])
                ->where('product_id', '!=', $copyId)
                ->where('text_value', $slug)
                ->exists() ? $slug.'-'.$copyId : $slug;

            DB::table('product_attribute_values')
                ->where('product_id', $copyId)
                ->where('attribute_id', $attributes['url_key'])
                ->where('locale', $locale)
                ->update(['text_value' => $slug]);
        }

        $sku = 'v'.$copyId.'-'.Str::lower(Str::random(4));

        DB::table('products')->where('id', $copyId)->update(['sku' => $sku]);

        $this->setValue($copyId, $attributes['sku'], 'text_value', $sku);
        $this->setValue($copyId, $attributes['price'], 'float_value', (float) $data['price']);
        $this->setValue($copyId, $attributes['status'], 'boolean_value', 1);
        $this->setValue($copyId, $attributes['product_number'], 'text_value', '');

        foreach (self::PACK_CODES as $code) {
            $this->setValue($copyId, $attributes[$code], 'integer_value', $code === $packCode ? $optionId : null);
        }
    }

    /**
     * Write one attribute value on a product, adding the row when it is missing.
     */
    protected function setValue(int $productId, int $attributeId, string $column, mixed $value): void
    {
        $exists = DB::table('product_attribute_values')->where('product_id', $productId)->where('attribute_id', $attributeId)->exists();

        if ($exists) {
            DB::table('product_attribute_values')->where('product_id', $productId)->where('attribute_id', $attributeId)->update([$column => $value]);

            return;
        }

        $channel = in_array($attributeId, [DB::table('attributes')->where('code', 'status')->value('id')], true) ? 'default' : null;

        DB::table('product_attribute_values')->insert([
            'product_id' => $productId,
            'attribute_id' => $attributeId,
            'channel' => $channel,
            'unique_id' => implode('|', array_filter([$channel, $productId, $attributeId])),
            $column => $value,
        ]);
    }

    /**
     * Label of a pack option in the given language.
     */
    protected function label(int $optionId, string $locale): ?string
    {
        return DB::table('attribute_option_translations')
            ->where('attribute_option_id', $optionId)
            ->whereIn('locale', [$locale, 'uk'])
            ->orderByRaw('locale = ? desc', [$locale])
            ->value('label') ?: DB::table('attribute_options')->where('id', $optionId)->value('admin_name');
    }

    /**
     * Put the new pack label into the name in place of the old one, or add it at the end.
     */
    protected function swapLabel(string $name, ?string $oldLabel, ?string $newLabel): string
    {
        if (blank($newLabel)) {
            return $name;
        }

        if (filled($oldLabel)) {
            foreach ([$oldLabel, str_replace(',', '.', $oldLabel), str_replace('.', ',', $oldLabel)] as $candidate) {
                if (str_contains($name, $candidate)) {
                    return str_replace($candidate, $newLabel, $name);
                }
            }
        }

        return trim($name.' '.$newLabel);
    }
}
