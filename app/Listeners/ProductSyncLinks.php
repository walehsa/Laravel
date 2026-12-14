<?php

namespace App\Listeners;

use Illuminate\Support\Facades\DB;

class ProductSyncLinks
{
    /**
     * Drop the supplier feed link of a product that has just been deleted.
     */
    public function afterDelete(int|string $id): void
    {
        DB::table('aquafamily_products')->where('product_id', (int) $id)->delete();
    }
}
