<?php

return [
    'api_key' => env('NOVAPOSHTA_API_KEY'),

    'sender_points' => [
        ['label' => 'Київ, відділення №10', 'city' => 'Київ', 'number' => 10, 'category' => 'Branch'],
        ['label' => 'Дніпро, відділення №1', 'city' => 'Дніпро', 'number' => 1, 'category' => 'Branch'],
        ['label' => 'Петропавлівська Борщагівка, поштомат №7737', 'city' => 'Петропавлівська Борщагівка', 'number' => 7737, 'category' => 'Postomat'],
        ['label' => 'Софіївська Борщагівка, Київська 56 (кур\'єр забирає)', 'city' => 'Софіївська Борщагівка', 'address' => 'Київська вул. 56', 'category' => 'Address'],
    ],
];
