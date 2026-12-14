<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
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
            'pack' => ['nullable', 'regex:/^pack_(weight|volume):\d+$/'],
            'price' => ['required', 'numeric', 'min:0'],
            'name' => ['nullable', 'required_without:pack', 'string', 'max:255'],
        ]);

        [$packCode, $optionId] = filled($data['pack'] ?? null) ? explode(':', $data['pack']) : [null, null];

        $optionId = $optionId === null ? null : (int) $optionId;

        $source = DB::table('products')->where('id', $id)->first();

        if (! $source || $source->type !== 'simple' || $source->parent_id) {
            return response()->json(['message' => 'Різновид можна додати тільки до простого товару.'], 422);
        }

        $attributes = DB::table('attributes')->whereIn('code', [...self::PACK_CODES, 'size_group', 'name', 'url_key', 'price', 'status', 'sku', 'product_number'])->pluck('id', 'code');

        $optionOk = $packCode === null || DB::table('attribute_options')->where('id', $optionId)->where('attribute_id', $attributes[$packCode])->exists();

        if (! $optionOk) {
            return response()->json(['message' => 'Такого фасування немає в списку.'], 422);
        }

        $group = $this->ensureGroup($id, $attributes['size_group']);

        $inGroup = DB::table('product_attribute_values')
            ->where('attribute_id', $attributes['size_group'])
            ->where('text_value', $group)
            ->pluck('product_id');

        $taken = $packCode !== null && DB::table('product_attribute_values')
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
     * Find simple products that can be linked to this product as another pack size.
     */
    public function search(int $id): JsonResponse
    {
        $query = trim((string) request('q'));

        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $groupAttr = DB::table('attributes')->where('code', 'size_group')->value('id');

        $group = DB::table('product_attribute_values')->where('product_id', $id)->where('attribute_id', $groupAttr)->value('text_value');

        $members = filled($group)
            ? DB::table('product_attribute_values')->where('attribute_id', $groupAttr)->where('text_value', $group)->pluck('product_id')->all()
            : [];

        $rows = DB::table('product_flat as f')
            ->join('products as p', 'p.id', '=', 'f.product_id')
            ->where('f.locale', 'uk')
            ->where('p.type', 'simple')
            ->whereNull('p.parent_id')
            ->where('f.product_id', '!=', $id)
            ->whereNotIn('f.product_id', $members)
            ->where(fn ($q) => $q->where('f.name', 'like', '%'.$query.'%')->orWhere('p.sku', 'like', '%'.$query.'%'))
            ->orderBy('f.name')
            ->limit(12)
            ->get(['f.product_id', 'f.name', 'p.sku', 'f.price']);

        return response()->json(['data' => $rows->map(fn ($r) => [
            'id' => $r->product_id,
            'name' => $r->name,
            'sku' => $r->sku,
            'price' => $r->price ? number_format($r->price, 2, '.', '') : null,
            'label' => $this->packLabelOf($r->product_id),
        ])]);
    }

    /**
     * Add an existing product to this product's pack group.
     */
    public function link(int $id): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $productId = (int) request()->validate(['product_id' => 'required|integer'])['product_id'];

        $target = DB::table('products')->where('id', $productId)->first();

        if (! $target || $target->type !== 'simple' || $target->parent_id || $productId === $id) {
            return response()->json(['message' => 'Цей товар не можна додати як різновид.'], 422);
        }

        $this->ensurePack($productId);

        $this->ensurePack($id);

        $groupAttr = DB::table('attributes')->where('code', 'size_group')->value('id');

        $group = $this->ensureGroup($id, $groupAttr);

        $this->writeGroup($productId, $groupAttr, $group);

        $this->reindex([$id, $productId]);

        return response()->json(['message' => 'Різновид додано.']);
    }

    /**
     * Take a product out of its pack group.
     */
    public function unlink(int $id): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $productId = (int) request()->validate(['product_id' => 'required|integer'])['product_id'];

        $groupAttr = DB::table('attributes')->where('code', 'size_group')->value('id');

        $this->writeGroup($productId, $groupAttr, '');

        $this->reindex([$id, $productId]);

        return response()->json(['message' => 'Прибрано з різновидів.']);
    }

    /**
     * Everything the variant drawer needs to show one product of the group.
     */
    public function show(int $id, int $vid): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        return response()->json($this->variantData($id, $vid));
    }

    /**
     * Save the fields edited in the variant drawer.
     */
    public function update(int $id, int $vid): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $this->assertInGroup($id, $vid);

        $data = request()->validate([
            'name_uk' => 'required|string|max:255',
            'name_ru' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'sku' => 'required|string|max:100',
            'stock' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean',
            'width' => 'nullable|string|max:20',
            'height' => 'nullable|string|max:20',
            'length' => 'nullable|string|max:20',
            'weight' => 'nullable|string|max:20',
            'pack' => ['nullable', 'regex:/^pack_(weight|volume):\d+$/'],
            'availability' => 'nullable|integer',
        ]);

        if (DB::table('products')->where('sku', $data['sku'])->where('id', '!=', $vid)->exists()) {
            return response()->json(['message' => 'Такий артикул уже є в іншого товару.'], 422);
        }

        [$packCode, $optionId] = filled($data['pack'] ?? null) ? explode(':', $data['pack']) : [null, null];

        $attrs = DB::table('attributes')->whereIn('code', ['name', 'price', 'sku', 'status', 'width', 'height', 'length', 'weight', 'pack_weight', 'pack_volume', 'size_group', 'availability'])->pluck('id', 'code');

        if ($packCode !== null && ! DB::table('attribute_options')->where('id', $optionId)->where('attribute_id', $attrs[$packCode])->exists()) {
            return response()->json(['message' => 'Такого фасування немає в списку.'], 422);
        }

        $groupMembers = $this->groupMembers($id);

        $clash = $packCode !== null && DB::table('product_attribute_values')
            ->whereIn('product_id', array_diff($groupMembers, [$vid]))
            ->where('attribute_id', $attrs[$packCode])
            ->where('integer_value', (int) $optionId)
            ->exists();

        if ($clash) {
            return response()->json(['message' => 'Таке фасування в цій групі вже є.'], 422);
        }

        foreach (['uk' => $data['name_uk'], 'ru' => $data['name_ru'] ?? ''] as $locale => $name) {
            if ($name === '') {
                continue;
            }

            $nameRows = DB::table('product_attribute_values')->where('product_id', $vid)->where('attribute_id', $attrs['name'])->where('locale', $locale);

            if ($nameRows->exists()) {
                $nameRows->update(['text_value' => $name]);
            } else {
                DB::table('product_attribute_values')->insert(['product_id' => $vid, 'attribute_id' => $attrs['name'], 'locale' => $locale, 'unique_id' => $locale.'|'.$vid.'|'.$attrs['name'], 'text_value' => $name]);
            }
        }

        DB::table('products')->where('id', $vid)->update(['sku' => $data['sku']]);

        $this->setValue($vid, $attrs['sku'], 'text_value', $data['sku']);
        $this->setValue($vid, $attrs['price'], 'float_value', (float) $data['price']);
        $this->setValue($vid, $attrs['status'], 'boolean_value', (int) ($data['status'] ?? 0));

        foreach (['width', 'height', 'length', 'weight'] as $field) {
            $this->setValue($vid, $attrs[$field], 'text_value', (string) ($data[$field] ?? ''));
        }

        foreach (self::PACK_CODES as $code) {
            $this->setValue($vid, $attrs[$code], 'integer_value', $code === $packCode ? (int) $optionId : null);
        }

        $availability = ! empty($data['availability']) && DB::table('attribute_options')->where('id', $data['availability'])->where('attribute_id', $attrs['availability'])->exists()
            ? (int) $data['availability']
            : null;

        $this->setValue($vid, $attrs['availability'], 'integer_value', $availability);

        DB::table('product_inventories')->updateOrInsert(
            ['product_id' => $vid, 'inventory_source_id' => 1, 'vendor_id' => 0],
            ['qty' => (int) ($data['stock'] ?? 0)],
        );

        $this->reindex([$vid]);

        return response()->json(['message' => 'Збережено.', 'variant' => $this->variantData($id, $vid)]);
    }

    /**
     * Upload a picture for a variant.
     */
    public function uploadImage(int $id, int $vid): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $this->assertInGroup($id, $vid);

        request()->validate(['image' => 'required|image|max:10240']);

        $file = request()->file('image');

        $path = 'products/'.$vid.'/'.Str::random(20).'.webp';

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return response()->json(['message' => 'Не вдалося прочитати картинку.'], 422);
        }

        if (imagesx($image) > 1600) {
            $image = imagescale($image, 1600, -1, IMG_BICUBIC);
        }

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 85);
        Storage::disk('public')->put($path, ob_get_clean());

        DB::table('product_images')->insert([
            'type' => 'images',
            'path' => $path,
            'product_id' => $vid,
            'position' => (int) DB::table('product_images')->where('product_id', $vid)->max('position') + 1,
        ]);

        ResponseCache::clear();

        return response()->json(['images' => $this->imagesOf($vid)]);
    }

    /**
     * Make a picture the main one, or delete it.
     */
    public function imageAction(int $id, int $vid, int $imageId): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $this->assertInGroup($id, $vid);

        $image = DB::table('product_images')->where('id', $imageId)->where('product_id', $vid)->first();

        abort_unless($image, 404);

        if (request('action') === 'delete') {
            DB::table('product_images')->where('id', $imageId)->delete();

            Storage::disk('public')->delete($image->path);
        } else {
            DB::table('product_images')->where('id', $imageId)->update(['position' => 0]);
        }

        foreach (DB::table('product_images')->where('product_id', $vid)->orderBy('position')->orderBy('id')->pluck('id')->values() as $i => $pid) {
            DB::table('product_images')->where('id', $pid)->update(['position' => $i + 1]);
        }

        ResponseCache::clear();

        return response()->json(['images' => $this->imagesOf($vid)]);
    }

    /**
     * Save the order of the pictures of a variant; the first one becomes the main picture.
     */
    public function orderImages(int $id, int $vid): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $this->assertInGroup($id, $vid);

        $order = array_map('intval', (array) request('order', []));

        $existing = DB::table('product_images')->where('product_id', $vid)->orderBy('position')->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all();

        $sorted = array_values(array_unique(array_merge(array_intersect($order, $existing), $existing)));

        foreach ($sorted as $i => $imageId) {
            DB::table('product_images')->where('id', $imageId)->update(['position' => $i + 1]);
        }

        ResponseCache::clear();

        return response()->json(['images' => $this->imagesOf($vid)]);
    }

    /**
     * Save the short title a variant has on the storefront tiles; an empty title removes it.
     */
    public function saveLabel(int $id): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('catalog.products.edit'), 401);

        $data = request()->validate([
            'product_id' => 'required|integer',
            'label' => 'nullable|string|max:80',
        ]);

        $this->assertInGroup($id, (int) $data['product_id']);

        $label = trim((string) ($data['label'] ?? ''));

        if ($label === '') {
            DB::table('variant_labels')->where('product_id', $data['product_id'])->delete();
        } else {
            DB::table('variant_labels')->updateOrInsert(
                ['product_id' => $data['product_id']],
                ['label' => $label, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        ResponseCache::clear();

        return response()->json(['message' => 'Підпис збережено.']);
    }

    /**
     * Ids of products sharing the pack group of the given product, itself included.
     *
     * @return array<int, int>
     */
    protected function groupMembers(int $id): array
    {
        $groupAttr = DB::table('attributes')->where('code', 'size_group')->value('id');

        $group = DB::table('product_attribute_values')->where('product_id', $id)->where('attribute_id', $groupAttr)->value('text_value');

        if (blank($group)) {
            return [$id];
        }

        return DB::table('product_attribute_values')->where('attribute_id', $groupAttr)->where('text_value', $group)->pluck('product_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Refuse to touch a product that is not part of the group.
     */
    protected function assertInGroup(int $id, int $vid): void
    {
        abort_unless(in_array($vid, $this->groupMembers($id), true), 404);
    }

    /**
     * Pictures of a product with their addresses.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function imagesOf(int $productId): array
    {
        return DB::table('product_images')->where('product_id', $productId)->orderBy('position')->orderBy('id')->get()
            ->map(fn ($i) => ['id' => $i->id, 'url' => Storage::url($i->path)])->all();
    }

    /**
     * Fields of one variant plus the pack options it may take.
     *
     * @return array<string, mixed>
     */
    protected function variantData(int $id, int $vid): array
    {
        $this->assertInGroup($id, $vid);

        $attrs = DB::table('attributes')->whereIn('code', ['name', 'price', 'status', 'width', 'height', 'length', 'weight', 'pack_weight', 'pack_volume', 'availability'])->pluck('id', 'code');

        $value = fn (string $code, string $column, ?string $locale = null) => DB::table('product_attribute_values')
            ->where('product_id', $vid)->where('attribute_id', $attrs[$code])
            ->when($locale, fn ($q) => $q->where('locale', $locale))
            ->value($column);

        $current = null;

        foreach (self::PACK_CODES as $code) {
            if ($optionId = $value($code, 'integer_value')) {
                $current = $code.':'.$optionId;
            }
        }

        $taken = [];

        foreach (array_diff($this->groupMembers($id), [$vid]) as $other) {
            foreach (self::PACK_CODES as $code) {
                if ($o = DB::table('product_attribute_values')->where('product_id', $other)->where('attribute_id', $attrs[$code])->value('integer_value')) {
                    $taken[] = $code.':'.$o;
                }
            }
        }

        $options = [];

        foreach (['pack_weight' => 'Вага', 'pack_volume' => 'Об\'єм'] as $code => $title) {
            foreach (DB::table('attribute_options')->where('attribute_id', $attrs[$code])->orderBy('sort_order')->orderBy('id')->pluck('id') as $oid) {
                $options[] = ['value' => $code.':'.$oid, 'group' => $title, 'label' => $this->label($oid, 'uk'), 'disabled' => in_array($code.':'.$oid, $taken, true)];
            }
        }

        $images = $this->imagesOf($vid);

        return [
            'id' => $vid,
            'name_uk' => (string) $value('name', 'text_value', 'uk'),
            'name_ru' => (string) $value('name', 'text_value', 'ru'),
            'price' => number_format((float) $value('price', 'float_value'), 2, '.', ''),
            'sku' => (string) DB::table('products')->where('id', $vid)->value('sku'),
            'stock' => (int) DB::table('product_inventories')->where('product_id', $vid)->sum('qty'),
            'status' => (bool) $value('status', 'boolean_value'),
            'width' => (string) $value('width', 'text_value'),
            'height' => (string) $value('height', 'text_value'),
            'length' => (string) $value('length', 'text_value'),
            'weight' => (string) $value('weight', 'text_value'),
            'availability' => $value('availability', 'integer_value'),
            'availability_options' => DB::table('attribute_options')->where('attribute_id', $attrs['availability'])->orderBy('sort_order')->get(['id', 'admin_name'])->map(fn ($o) => ['id' => $o->id, 'label' => $o->admin_name])->all(),
            'pack' => $current,
            'pack_label' => collect($options)->firstWhere('value', $current)['label'] ?? '—',
            'options' => $options,
            'images' => $images,
            'thumb' => $images[0]['url'] ?? null,
        ];
    }

    /**
     * Store the group code of a product.
     */
    protected function writeGroup(int $productId, int $groupAttr, string $group): void
    {
        DB::table('product_attribute_values')->updateOrInsert(
            ['product_id' => $productId, 'attribute_id' => $groupAttr],
            ['text_value' => $group, 'unique_id' => $productId.'|'.$groupAttr],
        );
    }

    /**
     * Refresh flat data of products and forget cached pages.
     *
     * @param  array<int, int>  $ids
     */
    protected function reindex(array $ids): void
    {
        foreach ($ids as $pid) {
            Event::dispatch('catalog.product.update.after', $this->productRepository->find($pid));
        }

        ResponseCache::clear();
    }

    /**
     * Pack size label of a product in Ukrainian, or null when none is set.
     */
    protected function packLabelOf(int $productId): ?string
    {
        $optionId = DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->whereIn('attribute_id', DB::table('attributes')->whereIn('code', self::PACK_CODES)->pluck('id'))
            ->whereNotNull('integer_value')
            ->value('integer_value');

        return $optionId ? $this->label((int) $optionId, 'uk') : null;
    }

    /**
     * Keep the product's pack size, or fill it in from the size written at the end of its name such as "5 кг" or "1 л".
     */
    protected function ensurePack(int $productId): bool
    {
        if ($this->packLabelOf($productId)) {
            return true;
        }

        $name = (string) DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->where('attribute_id', DB::table('attributes')->where('code', 'name')->value('id'))
            ->where('locale', 'uk')
            ->value('text_value');

        if (! preg_match('/(\d+(?:[.,]\d+)?)\s*(кг|л)\b[^\d]*$/u', $name, $match)) {
            return false;
        }

        $wanted = str_replace(',', '.', $match[1]).' '.$match[2];

        $code = $match[2] === 'кг' ? 'pack_weight' : 'pack_volume';

        $attribute = DB::table('attributes')->where('code', $code)->value('id');

        $optionId = null;

        foreach (DB::table('attribute_options')->where('attribute_id', $attribute)->orderBy('id')->pluck('admin_name', 'id') as $id => $label) {
            if (str_replace(',', '.', trim(preg_replace('/\s*\(.*\)$/u', '', $label))) === $wanted) {
                $optionId = $id;

                break;
            }
        }

        if (! $optionId) {
            return false;
        }
        $this->setValue($productId, $attribute, 'integer_value', $optionId);

        return true;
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
    protected function fillCopy(int $sourceId, int $copyId, $attributes, ?string $packCode, ?int $optionId, ?int $oldOption, array $data): void
    {
        foreach (['uk', 'ru'] as $locale) {
            $oldLabel = $oldOption ? $this->label($oldOption, $locale) : null;

            $newLabel = $optionId ? $this->label($optionId, $locale) : null;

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
