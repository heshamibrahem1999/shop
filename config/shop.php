<?php

return [
    /*
    | Default marketplace commission taken from a store's delivered
    | orders, as a percentage. Admins can override it per store.
    */
    'default_commission_percent' => env('SHOP_DEFAULT_COMMISSION_PERCENT', 10),

    'loyalty' => [
        // Points earned for each whole currency unit of a delivered
        // order's total (100 minor units).
        'earn_points_per_major' => env('SHOP_LOYALTY_EARN_PER_MAJOR', 1),
        // What one point is worth at checkout, in minor units.
        'redeem_minor_per_point' => env('SHOP_LOYALTY_REDEEM_MINOR_PER_POINT', 10),
        // Points can cover at most this share of the cart subtotal.
        'max_redeem_percent' => env('SHOP_LOYALTY_MAX_REDEEM_PERCENT', 20),
        // Earned points expire after this many months (0 = never).
        'expiry_months' => env('SHOP_LOYALTY_EXPIRY_MONTHS', 12),
    ],
];
