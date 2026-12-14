<?php

namespace App\Listeners;

use Spatie\ResponseCache\Facades\ResponseCache;

class ClearPageCache
{
    /**
     * Forget the cached storefront pages so a changed category shows at once.
     */
    public function handle(mixed $changed = null): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        ResponseCache::clear();
    }
}
