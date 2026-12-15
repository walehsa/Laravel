<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeo
{
    /**
     * Store name used in generated titles and descriptions.
     */
    public const STORE = 'Blue Crystal';

    /**
     * Build the page title: the saved meta title, or a name based template.
     */
    public static function title($product): string
    {
        $saved = trim((string) $product->meta_title);

        if ($saved !== '') {
            return $saved;
        }

        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $product->name)));

        $buy = app()->getLocale() === 'ru' ? 'купить' : 'купити';

        foreach (["{$name} — {$buy} в ".self::STORE, "{$name} | ".self::STORE] as $candidate) {
            if (mb_strlen($candidate) <= 70) {
                return $candidate;
            }
        }

        return $name;
    }

    /**
     * Build the meta description: the saved one, or a template with a short text snippet.
     */
    public static function description($product): string
    {
        $saved = trim((string) $product->meta_description);

        if ($saved !== '') {
            return $saved;
        }

        $ru = app()->getLocale() === 'ru';

        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $product->name)));

        $intro = $ru
            ? "Купить {$name} в интернет-магазине ".self::STORE.'.'
            : "Купити {$name} в інтернет-магазині ".self::STORE.'.';

        $outro = $ru ? 'Доставка по Украине.' : 'Доставка по Україні.';

        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) ($product->short_description ?: $product->description)))));

        $room = 158 - mb_strlen($intro) - mb_strlen($outro) - 2;

        $snippet = '';

        if ($room > 30 && $text !== '') {
            $snippet = Str::limit($text, $room, '…', true);
        }

        return trim($intro.' '.($snippet !== '' ? $snippet.' ' : '').$outro);
    }

    /**
     * Name of the stock state option ("Готово до відправки", "Немає в наявності"...).
     */
    public static function availabilityName(int $productId): string
    {
        $attributeId = DB::table('attributes')->where('code', 'availability')->value('id');

        $option = $attributeId
            ? DB::table('product_attribute_values')->where('product_id', $productId)->where('attribute_id', $attributeId)->value('integer_value')
            : null;

        if ($option) {
            return (string) DB::table('attribute_options')->where('id', $option)->value('admin_name');
        }

        $inStock = (int) DB::table('product_inventories')->where('product_id', $productId)->sum('qty') > 0;

        return $inStock ? 'Готово до відправки' : 'Немає в наявності';
    }

    /**
     * Schema.org availability URL for the stock state.
     */
    public static function schemaAvailability(int $productId): string
    {
        $name = self::availabilityName($productId);

        if (str_contains($name, 'Немає')) {
            return 'https://schema.org/OutOfStock';
        }

        if (str_contains($name, 'замовлення')) {
            return 'https://schema.org/BackOrder';
        }

        return 'https://schema.org/InStock';
    }

    /**
     * Brand label of the product, or null.
     */
    public static function brand(int $productId): ?string
    {
        $attributeId = DB::table('attributes')->where('code', 'brand')->value('id');

        $option = $attributeId
            ? DB::table('product_attribute_values')->where('product_id', $productId)->where('attribute_id', $attributeId)->value('integer_value')
            : null;

        return $option ? (DB::table('attribute_options')->where('id', $option)->value('admin_name') ?: null) : null;
    }

    /**
     * Category page title: the saved one, or a name based template.
     */
    public static function categoryTitle($category): string
    {
        $saved = trim((string) $category->meta_title);

        if ($saved !== '') {
            return $saved;
        }

        $buy = app()->getLocale() === 'ru' ? 'купить' : 'купити';

        return trim($category->name)." — {$buy} в ".self::STORE;
    }

    /**
     * Category meta description: the saved one, or a template with a snippet of the description.
     */
    public static function categoryDescription($category): string
    {
        $saved = trim((string) $category->meta_description);

        if ($saved !== '') {
            return $saved;
        }

        $ru = app()->getLocale() === 'ru';

        $name = trim($category->name);

        $intro = $ru ? "{$name} в интернет-магазине ".self::STORE.'.' : "{$name} в інтернет-магазині ".self::STORE.'.';

        $outro = $ru ? 'Большой выбор, доставка по Украине.' : 'Великий вибір, доставка по Україні.';

        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $category->description))));

        $room = 158 - mb_strlen($intro) - mb_strlen($outro) - 2;

        $snippet = ($room > 30 && $text !== '') ? Str::limit($text, $room, '…', true) : '';

        return trim($intro.' '.($snippet !== '' ? $snippet.' ' : '').$outro);
    }
}
