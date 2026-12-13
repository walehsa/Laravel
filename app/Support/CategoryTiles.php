<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\Category;

class CategoryTiles
{
    /**
     * Ancestors of a category from the top, without the root category.
     */
    public static function trail(Category $category): array
    {
        return Category::query()
            ->where('_lft', '<', $category->_lft)
            ->where('_rgt', '>', $category->_rgt)
            ->where('parent_id', '!=', 0)
            ->whereNotNull('parent_id')
            ->orderBy('_lft')
            ->get()
            ->map(fn ($item) => ['name' => $item->name, 'slug' => $item->slug])
            ->all();
    }

    /**
     * Active direct subcategories with a picture of one of their products.
     */
    public static function children(Category $category): array
    {
        return Category::query()
            ->where('parent_id', $category->id)
            ->where('status', 1)
            ->orderBy('position')
            ->orderBy('_lft')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'slug' => $item->slug,
                'image' => $item->logo_path ? $item->logo_url : static::productImage($item),
            ])
            ->all();
    }

    /**
     * Picture of an in-stock product of the category or its subcategories, if there is one.
     */
    protected static function productImage(Category $category): ?string
    {
        $path = DB::table('categories as c')
            ->join('product_categories as pc', 'pc.category_id', '=', 'c.id')
            ->join('product_images as pi', 'pi.product_id', '=', 'pc.product_id')
            ->leftJoin('product_inventories as inv', 'inv.product_id', '=', 'pc.product_id')
            ->where('c._lft', '>=', $category->_lft)
            ->where('c._rgt', '<=', $category->_rgt)
            ->orderByDesc(DB::raw('coalesce(inv.qty, 0) > 0'))
            ->orderBy('pi.id')
            ->value('pi.path');

        return $path ? Storage::url($path) : null;
    }
}
