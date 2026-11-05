<?php

return [
    'platform_country'       => env('SHIPPING_PLATFORM_COUNTRY', 'SA'),
    'allowed_countries'      => ['SA', 'AE', 'KW', 'QA', 'BH', 'OM'], // يمكنك جعلها env لاحقاً
    'default_weight_kg'      => env('SHIPPING_DEFAULT_WEIGHT', 0.5),
    'default_box_length_cm'  => env('SHIPPING_DEFAULT_LENGTH', 30),
    'default_box_width_cm'   => env('SHIPPING_DEFAULT_WIDTH', 20),
    'default_box_height_cm'  => env('SHIPPING_DEFAULT_HEIGHT', 15),
    'international_shipping' => env('SHIPPING_INTERNATIONAL', true),
    'policy_text'            => env('SHIPPING_POLICY_TEXT', 'يتم التوصيل خلال 3-7 أيام عمل حسب المنطقة'),
];