<?php

return [
    'supported_currencies' => ['SAR', 'USD', 'AED'],
    'cod_enabled' => env('PAYMENT_COD_ENABLED', true),
    'cod_fee' => env('PAYMENT_COD_FEE', 0),
    'cod_min_amount' => env('PAYMENT_COD_MIN', null),
    'cod_max_amount' => env('PAYMENT_COD_MAX', null),
    'cod_allowed_cities' => [],
];