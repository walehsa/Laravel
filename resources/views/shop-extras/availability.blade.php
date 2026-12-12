@php
    $availLocale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

    $availAttributeId = \Illuminate\Support\Facades\DB::table('attributes')->where('code', 'availability')->value('id');

    $availOption = $availAttributeId
        ? \Illuminate\Support\Facades\DB::table('product_attribute_values')
            ->where('product_id', $product->id)
            ->where('attribute_id', $availAttributeId)
            ->value('integer_value')
        : null;

    if ($availOption) {
        $availName = \Illuminate\Support\Facades\DB::table('attribute_options')->where('id', $availOption)->value('admin_name');

        $availLabel = \Illuminate\Support\Facades\DB::table('attribute_option_translations')
            ->where('attribute_option_id', $availOption)
            ->where('locale', $availLocale)
            ->value('label') ?: $availName;
    } else {
        $inStock = (int) \Illuminate\Support\Facades\DB::table('product_inventories')->where('product_id', $product->id)->sum('qty') > 0;

        $availName = $inStock ? 'Готово до відправки' : 'Немає в наявності';

        $availLabel = $availLocale === 'ru'
            ? ($inStock ? 'Готово к отправке' : 'Нет в наличии')
            : $availName;
    }

    $availColors = [
        'Готово до відправки' => ['#15803d', '#dcfce7'],
        'Готово до відправки (в наявності)' => ['#15803d', '#dcfce7'],
        'В наявності' => ['#15803d', '#dcfce7'],
        'Під замовлення' => ['#b45309', '#fef3c7'],
        'Немає в наявності' => ['#b91c1c', '#fee2e2'],
    ];

    [$availInk, $availBg] = $availColors[$availName] ?? ['#374151', '#f3f4f6'];
@endphp

<div style="margin:10px 0 0">
    <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;font-size:14px;font-weight:600;color:{{ $availInk }};background:{{ $availBg }}">
        <span style="width:8px;height:8px;border-radius:50%;background:{{ $availInk }}"></span>
        {{ $availLabel }}
    </span>
</div>
