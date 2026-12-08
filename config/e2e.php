<?php

return [
    'accounts' => [
        'kasir' => [
            'email' => env('E2E_KASIR_EMAIL'),
            'password' => env('E2E_KASIR_PASSWORD'),
        ],
    ],
    'menu' => [
        'code' => env('E2E_MENU_CODE', 'E2E001'),
        'name' => env('E2E_MENU_NAME', 'Menu Uji E2E'),
        'category' => env('E2E_MENU_CATEGORY', 'makanan'),
        'price' => (int) env('E2E_MENU_PRICE', 25000),
        'unit' => env('E2E_MENU_UNIT', 'porsi'),
        'stock' => (int) env('E2E_MENU_STOCK', 100),
    ],
    'toppings' => [
        'stocked' => [
            'name' => env('E2E_TOPPING_STOCKED_NAME', 'E2E Topping Stok'),
            'price' => (int) env('E2E_TOPPING_STOCKED_PRICE', 3000),
            'stock' => (int) env('E2E_TOPPING_STOCKED_STOCK', 25),
        ],
        'unstocked' => [
            'name' => env('E2E_TOPPING_UNSTOCKED_NAME', 'E2E Topping Tanpa Stok'),
            'price' => (int) env('E2E_TOPPING_UNSTOCKED_PRICE', 2000),
        ],
    ],
];
