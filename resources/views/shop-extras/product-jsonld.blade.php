@php
    $ldLocale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

    $ldFlat = \Illuminate\Support\Facades\DB::table('product_flat')
        ->where('product_id', $product->id)
        ->where('locale', $ldLocale)
        ->first();

    $ldBrandId = \Illuminate\Support\Facades\DB::table('product_attribute_values as v')
        ->join('attributes as a', 'a.id', '=', 'v.attribute_id')
        ->where('v.product_id', $product->id)
        ->where('a.code', 'brand')
        ->value('v.integer_value');

    $ldBrand = $ldBrandId
        ? (\Illuminate\Support\Facades\DB::table('attribute_option_translations')
            ->where('attribute_option_id', $ldBrandId)
            ->where('locale', $ldLocale)
            ->value('label') ?: \Illuminate\Support\Facades\DB::table('attribute_options')->where('id', $ldBrandId)->value('admin_name'))
        : null;

    $ldImages = \Illuminate\Support\Facades\DB::table('product_images')
        ->where('product_id', $product->id)
        ->orderBy('position')
        ->orderBy('id')
        ->limit(5)
        ->pluck('path')
        ->map(fn ($path) => url('storage/'.$path))
        ->all();

    $ldQty = (int) \Illuminate\Support\Facades\DB::table('product_inventories')->where('product_id', $product->id)->sum('qty');

    $ldPrice = $ldFlat ? (float) $ldFlat->price : 0;

    if ($ldFlat && $ldFlat->special_price !== null && (float) $ldFlat->special_price > 0 && (float) $ldFlat->special_price < $ldPrice) {
        $ldPrice = (float) $ldFlat->special_price;
    }

    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $ldFlat->name ?? $product->name,
        'sku' => $product->sku,
        'description' => trim(strip_tags((string) ($ldFlat->short_description ?: $ldFlat->description ?? ''))),
        'url' => url()->current(),
    ];

    if ($ldImages) {
        $ld['image'] = $ldImages;
    }

    if ($ldBrand) {
        $ld['brand'] = ['@type' => 'Brand', 'name' => $ldBrand];
    }

    if ($ldPrice > 0) {
        $ld['offers'] = [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => 'UAH',
            'price' => number_format($ldPrice, 2, '.', ''),
            'availability' => $ldQty > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ];
    }
@endphp

<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
