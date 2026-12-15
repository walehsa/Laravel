<?php

namespace App\Providers;

use App\Http\Requests\ProductForm;
use App\Listeners\ClearPageCache;
use App\Listeners\ProductFlatCategory;
use App\Listeners\ProductSyncLinks;
use App\Listeners\ProductTranslations;
use App\Listeners\ProductUrlKey;
use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\ServiceProvider;
use Webkul\Admin\Http\Requests\ProductForm as AdminProductForm;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $allowedIPs = array_map('trim', explode(',', config('app.debug_allowed_ips', '')));

        $allowedIPs = array_filter($allowedIPs);

        if (empty($allowedIPs)) {
            return;
        }

        if (in_array(Request::ip(), $allowedIPs)) {
            Debugbar::enable();
        } else {
            Debugbar::disable();
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ParallelTesting::setUpTestDatabase(function (string $database, int $token) {
            Artisan::call('db:seed');
        });

        $this->app->register(BlogServiceProvider::class);

        $this->app->register(WayForPayServiceProvider::class);

        $this->registerProductPageExtras();

        $this->registerProductTranslations();

        $this->app->bind(AdminProductForm::class, ProductForm::class);
    }

    /**
     * Render the characteristics table and the YouTube video after the product description.
     */
    protected function registerProductPageExtras(): void
    {
        Event::listen('bagisto.shop.products.view.description.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shop-extras.product-extras');
        });

        Event::listen('bagisto.shop.products.price.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shop-extras.availability');
        });

        Event::listen('bagisto.shop.products.short_description.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shop-extras.size-switcher');
        });

        Event::listen('bagisto.admin.layout.body.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('admin-extras.back-to-top');
        });

        Event::listen('bagisto.shop.layout.body.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shop-extras.back-to-top');
            $viewRenderEventManager->addTemplate('shop-extras.cookie-banner');
        });

        Event::listen('bagisto.shop.components.layouts.header.mobile.drawer.categories.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shop-extras.mobile-info-links');
        });
    }

    /**
     * Show the other language fields on the admin product form and save them with the product.
     */
    protected function registerProductTranslations(): void
    {
        Event::listen('bagisto.admin.catalog.product.edit.form.general.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('admin-extras.product-translations');
        });

        Event::listen('bagisto.admin.catalog.product.edit.form.general.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('admin-extras.product-characteristics');
            $viewRenderEventManager->addTemplate('admin-extras.tooltips');
        });

        Event::listen('bagisto.admin.catalog.product.edit.form.images.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('admin-extras.product-main-image');
        });

        Event::listen('catalog.product.update.before', [ProductTranslations::class, 'beforeUpdate']);

        Event::listen('catalog.product.update.after', [ProductUrlKey::class, 'afterSave']);

        Event::listen('catalog.product.create.after', [ProductUrlKey::class, 'afterSave']);

        Event::listen('catalog.product.update.after', [ProductFlatCategory::class, 'afterSave']);

        Event::listen('catalog.product.create.after', [ProductFlatCategory::class, 'afterSave']);

        Event::listen('catalog.product.delete.after', [ProductSyncLinks::class, 'afterDelete']);

        Event::listen('catalog.category.create.after', [ClearPageCache::class, 'handle']);

        Event::listen('catalog.category.update.after', [ClearPageCache::class, 'handle']);

        Event::listen('catalog.category.delete.after', [ClearPageCache::class, 'handle']);

        Event::listen('catalog.product.update.after', [ClearPageCache::class, 'handle']);

        Event::listen('catalog.product.delete.after', [ClearPageCache::class, 'handle']);
    }
}
