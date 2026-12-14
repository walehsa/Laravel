<?php

namespace App\Providers;

use App\Http\Controllers\Blog\AdminBlogController;
use App\Http\Controllers\Blog\ShopBlogController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\PackVariantController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

class BlogServiceProvider extends ServiceProvider
{
    /**
     * Register the blog menu item, permissions and routes.
     */
    public function boot(): void
    {
        $this->registerAdminEntries();

        $this->registerRoutes();
    }

    /**
     * Add the Blog item to the admin sidebar and its permissions.
     */
    protected function registerAdminEntries(): void
    {
        config([
            'menu.admin' => array_merge(config('menu.admin', []), [[
                'key' => 'blog',
                'name' => 'Блог',
                'route' => 'admin.blog.index',
                'sort' => 5,
                'icon' => 'icon-cms',
            ]]),
            'acl' => array_merge(config('acl', []), [
                ['key' => 'blog', 'name' => 'Блог', 'route' => 'admin.blog.index', 'sort' => 7],
                ['key' => 'blog.create', 'name' => 'Створення', 'route' => ['admin.blog.create', 'admin.blog.store'], 'sort' => 1],
                ['key' => 'blog.edit', 'name' => 'Редагування', 'route' => ['admin.blog.edit', 'admin.blog.update'], 'sort' => 2],
                ['key' => 'blog.delete', 'name' => 'Видалення', 'route' => 'admin.blog.destroy', 'sort' => 3],
            ]),
        ]);
    }

    /**
     * Admin routes sit behind the admin guard, storefront routes use the shop group.
     */
    protected function registerRoutes(): void
    {
        Route::middleware(['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class])
            ->prefix(config('app.admin_url').'/blog')
            ->controller(AdminBlogController::class)
            ->group(function () {
                Route::get('/', 'index')->name('admin.blog.index');
                Route::get('create', 'create')->name('admin.blog.create');
                Route::post('create', 'store')->name('admin.blog.store');
                Route::get('edit/{id}', 'edit')->name('admin.blog.edit');
                Route::put('edit/{id}', 'update')->name('admin.blog.update');
                Route::delete('edit/{id}', 'destroy')->name('admin.blog.destroy');
            });

        Route::middleware(['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class])
            ->post(config('app.admin_url').'/catalog/products/pack-variant/{id}', [PackVariantController::class, 'store'])
            ->name('admin.catalog.products.pack_variant.store');

        Route::middleware(['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class])
            ->prefix(config('app.admin_url').'/catalog/products/pack-variant/{id}')
            ->controller(PackVariantController::class)
            ->group(function () {
                Route::get('search', 'search')->name('admin.catalog.products.pack_variant.search');
                Route::post('link', 'link')->name('admin.catalog.products.pack_variant.link');
                Route::post('unlink', 'unlink')->name('admin.catalog.products.pack_variant.unlink');
                Route::post('label', 'saveLabel')->name('admin.catalog.products.pack_variant.label');
                Route::get('item/{vid}', 'show')->name('admin.catalog.products.pack_variant.show');
                Route::post('item/{vid}', 'update')->name('admin.catalog.products.pack_variant.update');
                Route::post('item/{vid}/image', 'uploadImage')->name('admin.catalog.products.pack_variant.image');
                Route::post('item/{vid}/images-order', 'orderImages')->name('admin.catalog.products.pack_variant.images_order');
                Route::post('item/{vid}/image/{imageId}', 'imageAction')->name('admin.catalog.products.pack_variant.image_action');
            });

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->get('calculator', [CalculatorController::class, 'index'])
            ->name('shop.calculator.index');

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->get('tracking', [TrackingController::class, 'index'])
            ->name('shop.tracking.index');

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->controller(ShopBlogController::class)
            ->group(function () {
                Route::get('blog', 'index')->name('shop.blog.index');
                Route::get('blog/latest', 'latest')->name('shop.blog.latest');
                Route::get('blog/{slug}', 'show')->name('shop.blog.show');
            });
    }
}
