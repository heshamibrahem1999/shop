<?php

/*
 |--------------------------------------------------------------------------
 | Shop desktop homepage presentation data
 |--------------------------------------------------------------------------
 |
 | Homepage presentation data.
 | Replace these arrays with catalog, promotion and vendor queries as those
 | modules are completed.
 */

return [
    'heroSlides' => [
        ['image' => 'assets/images/hero/hero-01.webp', 'alt' => 'Online shopping cart with parcels and shopping bags'],
        ['image' => 'assets/images/hero/hero-02.webp', 'alt' => 'Traditional homeware and decorative kitchen products'],
        ['image' => 'assets/images/hero/hero-03.webp', 'alt' => 'Colorful shopping bags from a retail store'],
        ['image' => 'assets/images/hero/hero-04.webp', 'alt' => 'Handmade necklaces and accessories on display'],
        ['image' => 'assets/images/hero/hero-05.webp', 'alt' => 'Paper shopping bag against a blue background'],
        ['image' => 'assets/images/hero/hero-06.webp', 'alt' => 'Customer enjoying a shopping trip'],
        ['image' => 'assets/images/hero/hero-07.webp', 'alt' => 'Customer with colorful shopping bags'],
        ['image' => 'assets/images/hero/hero-08.webp', 'alt' => 'Colorful wallets and accessories on store shelves'],
    ],

    'categories' => [
        ['name' => 'Fashion', 'image' => 'assets/images/catalog/category-fashion.webp'],
        ['name' => 'Electronics', 'image' => 'assets/images/catalog/category-electronics.webp'],
        ['name' => 'Home & Living', 'image' => 'assets/images/catalog/category-home-living.webp'],
        ['name' => 'Beauty', 'image' => 'assets/images/catalog/category-beauty.webp'],
    ],

    'flashDeals' => [
        ['name' => 'Samsung Phone', 'image' => 'assets/images/catalog/flash-samsung-phone.webp', 'price' => '$1,000', 'oldPrice' => '$1,499', 'discount' => '-33%'],
        ['name' => 'White T-shirt', 'image' => 'assets/images/catalog/flash-white-shirt.webp', 'price' => '$10', 'oldPrice' => '$20', 'discount' => '-50%'],
        ['name' => 'Wireless Headphones', 'image' => 'assets/images/catalog/flash-headphones.webp', 'price' => '$60', 'oldPrice' => '$100', 'discount' => '-40%'],
    ],

    'bestSellers' => [
        ['name' => 'iPhone 15', 'image' => 'assets/images/catalog/best-iphone-15.webp', 'price' => '$999', 'rating' => '4.8', 'reviews' => '12.4k'],
        ['name' => 'Running Shoes', 'image' => 'assets/images/catalog/best-running-shoes.webp', 'price' => '$75', 'rating' => '4.7', 'reviews' => '8.9k'],
        ['name' => 'Smartwatch', 'image' => 'assets/images/catalog/best-smartwatch.webp', 'price' => '$129', 'rating' => '4.8', 'reviews' => '6.1k'],
        ['name' => "Men's Perfume", 'image' => 'assets/images/catalog/best-perfume.webp', 'price' => '$49', 'rating' => '4.7', 'reviews' => '4.2k'],
    ],

    'newArrivals' => [
        ['name' => 'Hoodie', 'image' => 'assets/images/catalog/new-hoodie.webp', 'price' => '$39', 'rating' => '4.6', 'reviews' => '1.9k'],
        ['name' => 'Noise Headphones', 'image' => 'assets/images/catalog/new-headphones.webp', 'price' => '$89', 'rating' => '4.8', 'reviews' => '3.4k'],
        ['name' => 'Table Lamp', 'image' => 'assets/images/catalog/new-table-lamp.webp', 'price' => '$29', 'rating' => '4.7', 'reviews' => '2.2k'],
        ['name' => 'Face Cream', 'image' => 'assets/images/catalog/new-face-cream.webp', 'price' => '$24', 'rating' => '4.8', 'reviews' => '5.6k'],
    ],

    'featuredProducts' => [
        ['name' => 'Smart TV 55”', 'image' => 'assets/images/catalog/featured-tv.webp', 'price' => '$549', 'oldPrice' => '$699', 'discount' => '-21%'],
        ['name' => 'Coffee Maker', 'image' => 'assets/images/catalog/featured-coffee-maker.webp', 'price' => '$79', 'oldPrice' => '$99', 'discount' => '-20%'],
        ['name' => 'Sofa 3-Seater', 'image' => 'assets/images/catalog/featured-sofa.webp', 'price' => '$699', 'oldPrice' => '$899', 'discount' => '-22%'],
        ['name' => 'Wireless Earbuds', 'image' => 'assets/images/catalog/featured-earbuds.webp', 'price' => '$49', 'oldPrice' => '$79', 'discount' => '-38%'],
        ['name' => 'Office Chair', 'image' => 'assets/images/catalog/featured-office-chair.webp', 'price' => '$149', 'oldPrice' => '$199', 'discount' => '-25%'],
        ['name' => 'Cookware Set', 'image' => 'assets/images/catalog/featured-cookware.webp', 'price' => '$99', 'oldPrice' => '$149', 'discount' => '-34%'],
    ],

    'vendors' => [
        ['name' => 'Nike Store', 'image' => 'assets/images/catalog/vendor-nike.webp', 'rating' => '4.9', 'reviews' => '12k'],
        ['name' => 'Samsung Official Store', 'image' => 'assets/images/catalog/vendor-samsung.webp', 'rating' => '4.8', 'reviews' => '95k'],
        ['name' => 'LG Store', 'image' => 'assets/images/catalog/vendor-lg.webp', 'rating' => '4.7', 'reviews' => '62k'],
        ['name' => 'Adidas Store', 'image' => 'assets/images/catalog/vendor-adidas.webp', 'rating' => '4.8', 'reviews' => '77k'],
    ],

    'benefits' => [
        ['icon' => 'truck', 'title' => 'Fast Delivery', 'description' => 'Get your orders quickly, nationwide.'],
        ['icon' => 'shield-check', 'title' => 'Secure Payments', 'description' => 'Shop safely with trusted payment options.'],
        ['icon' => 'store', 'title' => 'Trusted Sellers', 'description' => 'Buy from verified and top-rated vendors.'],
        ['icon' => 'refresh-cw', 'title' => 'Easy Returns', 'description' => 'Not satisfied? Return easily within 7 days.'],
    ],

    // UI-only countdown for the design review. Replace with a real campaign end time.
    'flashDealPreviewSeconds' => 30276,
];
