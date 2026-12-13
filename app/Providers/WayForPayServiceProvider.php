<?php

namespace App\Providers;

use App\Http\Controllers\WayForPayController;
use App\Payment\WayForPay;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class WayForPayServiceProvider extends ServiceProvider
{
    /**
     * Register the payment method, its admin settings and its routes.
     */
    public function boot(): void
    {
        $this->registerPaymentMethod();

        $this->registerAdminSettings();

        $this->registerRoutes();
    }

    /**
     * Add the WayForPay card payment to the payment methods of the store. It stays off until switched on in the admin.
     */
    protected function registerPaymentMethod(): void
    {
        config([
            'payment_methods.wayforpay' => [
                'class' => WayForPay::class,
                'code' => 'wayforpay',
                'title' => 'Оплата карткою онлайн',
                'description' => 'Visa, Mastercard, Apple Pay, Google Pay. Безпечна оплата на сторінці WayForPay.',
                'active' => false,
                'sort' => 3,
            ],
        ]);
    }

    /**
     * Add the WayForPay block to Configuration, Sales, Payment methods.
     */
    protected function registerAdminSettings(): void
    {
        config([
            'core' => array_merge(config('core', []), [[
                'key' => 'sales.payment_methods.wayforpay',
                'name' => 'WayForPay (оплата карткою онлайн)',
                'info' => 'Оплата карткою на сайті. Дані картки вводяться на захищеній сторінці WayForPay, магазин їх не бачить. Логін і секретний ключ беруться в особистому кабінеті WayForPay.',
                'sort' => 3,
                'fields' => [
                    [
                        'name' => 'active',
                        'title' => 'Статус',
                        'type' => 'boolean',
                        'channel_based' => true,
                        'locale_based' => false,
                    ], [
                        'name' => 'title',
                        'title' => 'Назва для покупця',
                        'type' => 'text',
                        'depends' => 'active:1',
                        'validation' => 'required_if:active,1',
                        'channel_based' => true,
                        'locale_based' => true,
                    ], [
                        'name' => 'description',
                        'title' => 'Опис для покупця',
                        'type' => 'textarea',
                        'depends' => 'active:1',
                        'channel_based' => true,
                        'locale_based' => true,
                    ], [
                        'name' => 'merchant_account',
                        'title' => 'Логін мерчанта (Merchant account)',
                        'type' => 'text',
                        'depends' => 'active:1',
                        'validation' => 'required_if:active,1',
                        'channel_based' => true,
                        'locale_based' => false,
                    ], [
                        'name' => 'secret_key',
                        'title' => 'Секретний ключ (Secret key)',
                        'type' => 'password',
                        'depends' => 'active:1',
                        'validation' => 'required_if:active,1',
                        'channel_based' => true,
                        'locale_based' => false,
                    ], [
                        'name' => 'merchant_domain',
                        'title' => 'Домен сайту (як зареєстровано у WayForPay)',
                        'type' => 'text',
                        'info' => 'Наприклад bluecrystal.com.ua. Якщо залишити порожнім, береться з адреси сайту.',
                        'depends' => 'active:1',
                        'channel_based' => true,
                        'locale_based' => false,
                    ], [
                        'name' => 'sort',
                        'title' => 'Порядок показу',
                        'type' => 'number',
                        'depends' => 'active:1',
                        'validation' => 'required_if:active,1|integer|min:1',
                        'channel_based' => true,
                        'locale_based' => false,
                    ],
                ],
            ]]),
        ]);
    }

    /**
     * The customer's pages sit in the shop group. The gateway's own calls are exempt from the forgery check.
     */
    protected function registerRoutes(): void
    {
        Route::middleware(['web', 'cart.buy_now'])
            ->prefix('wayforpay')
            ->controller(WayForPayController::class)
            ->group(function () {
                Route::get('redirect', 'redirect')->name('wayforpay.redirect');

                Route::get('return', 'returnPage')->name('wayforpay.return');

                Route::post('return', 'returnPost')
                    ->withoutMiddleware(PreventRequestForgery::class)
                    ->name('wayforpay.return.post');

                Route::post('callback', 'callback')
                    ->withoutMiddleware(PreventRequestForgery::class)
                    ->name('wayforpay.callback');
            });
    }
}
