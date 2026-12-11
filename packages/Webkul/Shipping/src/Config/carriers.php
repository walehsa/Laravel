<?php

use Webkul\Shipping\Carriers\FlatRate;
use Webkul\Shipping\Carriers\Free;
use Webkul\Shipping\Carriers\NovaPoshta;

return [
    'flatrate' => [
        'code' => 'flatrate',
        'title' => 'Flat Rate',
        'description' => 'Flat Rate Shipping',
        'active' => true,
        'default_rate' => '10',
        'type' => 'per_unit',
        'class' => FlatRate::class,
    ],

    'free' => [
        'code' => 'free',
        'title' => 'Free Shipping',
        'description' => 'Free Shipping',
        'active' => true,
        'default_rate' => '0',
        'class' => Free::class,
    ],

    'novaposhta' => [
        'code' => 'novaposhta',
        'title' => 'Нова Пошта',
        'description' => 'Доставка у відділення або поштомат. Вартість — за тарифами Нової Пошти.',
        'active' => true,
        'default_rate' => '0',
        'class' => NovaPoshta::class,
    ],
];
