<?php

namespace App\Listeners;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductUrlKey
{
    /**
     * Converts Cyrillic product url keys to Latin letters after a product is saved.
     */
    public function afterSave($product): void
    {
        $this->latinize((int) $product->id);
    }

    /**
     * Converts every Cyrillic url key of the product in the attribute values and in the flat table.
     */
    public function latinize(int $productId): void
    {
        $attributeId = DB::table('attributes')->where('code', 'url_key')->value('id');

        $rows = DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->where('attribute_id', $attributeId)
            ->get();

        foreach ($rows as $row) {
            $value = (string) $row->text_value;

            if (! preg_match('/[^\x20-\x7E]/', $value)) {
                continue;
            }

            $slug = $this->uniqueSlug($value, $row->locale, $productId, $attributeId);

            DB::table('product_attribute_values')->where('id', $row->id)->update(['text_value' => $slug]);

            DB::table('product_flat')
                ->where('product_id', $productId)
                ->where('url_key', $value)
                ->update(['url_key' => $slug]);
        }
    }

    /**
     * Builds a Latin slug that no other product uses yet.
     */
    protected function uniqueSlug(string $value, ?string $locale, int $productId, int $attributeId): string
    {
        $slug = Str::slug($value, '-', in_array($locale, ['uk', 'ru'], true) ? $locale : 'uk');

        $slug = $slug !== '' ? $slug : 'product-'.$productId;

        $taken = DB::table('product_attribute_values')
            ->where('attribute_id', $attributeId)
            ->where('product_id', '!=', $productId)
            ->where('text_value', $slug)
            ->exists();

        return $taken ? $slug.'-'.$productId : $slug;
    }
}
