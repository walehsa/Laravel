<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Availability
{
    /**
     * Colours (text, background) for each availability option name.
     *
     * @var array<string, array<int, string>>
     */
    protected const COLORS = [
        'Готово до відправки' => ['#15803d', '#dcfce7'],
        'Готово до відправки (в наявності)' => ['#15803d', '#dcfce7'],
        'В наявності' => ['#15803d', '#dcfce7'],
        'Під замовлення' => ['#b45309', '#fef3c7'],
        'Немає в наявності' => ['#b91c1c', '#fee2e2'],
    ];

    /**
     * Get the label and colours of a product availability badge.
     *
     * @return array{label: string, ink: string, bg: string}
     */
    public static function forProduct(int $productId): array
    {
        $locale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

        $attributeId = DB::table('attributes')->where('code', 'availability')->value('id');

        $optionId = $attributeId
            ? DB::table('product_attribute_values')
                ->where('product_id', $productId)
                ->where('attribute_id', $attributeId)
                ->value('integer_value')
            : null;

        if ($optionId) {
            $name = DB::table('attribute_options')->where('id', $optionId)->value('admin_name');

            $label = DB::table('attribute_option_translations')
                ->where('attribute_option_id', $optionId)
                ->where('locale', $locale)
                ->value('label') ?: $name;
        } else {
            $inStock = (int) DB::table('product_inventories')->where('product_id', $productId)->sum('qty') > 0;

            $name = $inStock ? 'Готово до відправки' : 'Немає в наявності';

            $label = $locale === 'ru' ? ($inStock ? 'Готово к отправке' : 'Нет в наличии') : $name;
        }

        [$ink, $bg] = self::COLORS[$name] ?? ['#374151', '#f3f4f6'];

        return ['label' => (string) $label, 'ink' => $ink, 'bg' => $bg];
    }
}
