<?php

return [
    'enabled'            => env('TAX_ENABLED', true),
    'rate'               => env('TAX_RATE', 15.00),
    'name'               => env('TAX_NAME', 'ضريبة القيمة المضافة'),
    'number'             => env('TAX_NUMBER', null),
    'prices_include_tax' => env('TAX_PRICES_INCLUDE', true),
    'exempt_charities'   => env('TAX_EXEMPT_CHARITIES', false),
];