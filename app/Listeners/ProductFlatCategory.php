<?php

namespace App\Listeners;

use Illuminate\Support\Facades\DB;

class ProductFlatCategory
{
    /**
     * Copies the parent category names onto the variants in the product flat table.
     */
    public function afterSave($product): void
    {
        $this->sync();
    }

    /**
     * Fills the category column of every variant from its parent product.
     */
    public function sync(): void
    {
        DB::table('product_flat as f')
            ->join('products as p', 'p.id', '=', 'f.product_id')
            ->join('product_flat as pf', function ($join) {
                $join->on('pf.product_id', '=', 'p.parent_id')
                    ->on('pf.locale', '=', 'f.locale')
                    ->on('pf.channel', '=', 'f.channel');
            })
            ->whereNotNull('p.parent_id')
            ->update(['f.category_name' => DB::raw('pf.category_name')]);
    }
}
