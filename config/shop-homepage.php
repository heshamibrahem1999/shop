<?php

/*
 |--------------------------------------------------------------------------
 | Shop homepage presentation data
 |--------------------------------------------------------------------------
 |
 | Hero slides and benefit highlights for the homepage. Categories,
 | products and vendors come from the catalog tables.
 */

return [
    'heroSlides' => [
        ['image' => 'assets/images/hero/hero-01.webp', 'alt' => 'Online shopping cart with parcels and shopping bags'],
        ['image' => 'assets/images/hero/hero-03.webp', 'alt' => 'Colorful shopping bags from a retail store'],
        ['image' => 'assets/images/hero/hero-06.webp', 'alt' => 'Customer enjoying a shopping trip'],
        ['image' => 'assets/images/hero/hero-08.webp', 'alt' => 'Colorful wallets and accessories on store shelves'],
    ],

    'benefits' => [
        ['icon' => 'truck', 'title' => 'Fast Delivery', 'description' => 'Get your orders quickly, nationwide.'],
        ['icon' => 'shield-check', 'title' => 'Secure Payments', 'description' => 'Shop safely with trusted payment options.'],
        ['icon' => 'store', 'title' => 'Trusted Sellers', 'description' => 'Buy from verified and top-rated vendors.'],
        ['icon' => 'refresh-cw', 'title' => 'Easy Returns', 'description' => 'Not satisfied? Return easily within 7 days.'],
    ],

];
