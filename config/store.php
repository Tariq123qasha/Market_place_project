<?php

return [
    'products_per_page'           => env('STORE_PRODUCTS_PER_PAGE', 24),
    'price_display'               => env('STORE_PRICE_DISPLAY', 'including_tax'),
    'guest_checkout'              => env('STORE_GUEST_CHECKOUT', true),
    'min_order_amount'            => env('STORE_MIN_ORDER_AMOUNT', 0),
    'max_order_amount'            => env('STORE_MAX_ORDER_AMOUNT', null),
    'payment_timeout_minutes'     => env('STORE_PAYMENT_TIMEOUT', 30),
    'cart_expiry_hours'           => env('STORE_CART_EXPIRY', 24),
    'out_of_stock_behavior'       => env('STORE_OUT_OF_STOCK', 'hide'),
    'enable_compare'              => env('STORE_ENABLE_COMPARE', true),
    'enable_wishlist'             => env('STORE_ENABLE_WISHLIST', true),
    'return_window_days'          => env('STORE_RETURN_WINDOW', 15),
    'allow_change_of_mind_return' => env('STORE_ALLOW_CHANGE_MIND', true),
    'change_of_mind_fee'          => env('STORE_CHANGE_MIND_FEE', 10.00),
    'refund_processing_days'      => env('STORE_REFUND_DAYS', 7),
];