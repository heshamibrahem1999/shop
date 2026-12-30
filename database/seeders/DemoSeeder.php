<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Enums\AccountType;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Models\Order;
use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Shipping\Models\ShippingZone;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * A fuller demo marketplace on top of the base catalog: two more
 * active stores with their own owners, extra categories and products
 * (reusing the catalog images already in public/assets), delivered
 * and pending orders for the demo buyer, reviews, coupons and
 * shipping zones. Every record is keyed so reseeding updates in
 * place instead of duplicating.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->seedCategories();

        $northStar = $this->seedStore(
            ownerEmail: 'northstar@example.com',
            ownerName: 'North Star Seller',
            storeName: 'North Star Store',
            slug: 'north-star-store',
            email: 'hello@northstar.example',
        );

        $delta = $this->seedStore(
            ownerEmail: 'delta@example.com',
            ownerName: 'Delta Seller',
            storeName: 'Delta Home Goods',
            slug: 'delta-home-goods',
            email: 'hello@deltahome.example',
        );

        $products = [
            // store, name, category slug, image, price, compare-at, stock, sku prefix
            [$northStar, 'Trail Running Shoes', 'sports', 'best-running-shoes.webp', 8900, 12000, 34, 'NS'],
            [$northStar, 'Smart Fitness Watch', 'sports', 'best-smartwatch.webp', 14900, null, 21, 'NS'],
            [$northStar, 'Studio Headphones', 'electronics', 'new-headphones.webp', 11900, 15900, 17, 'NS'],
            [$northStar, 'Everyday Hoodie', 'fashion', 'new-hoodie.webp', 4500, null, 64, 'NS'],
            [$delta, 'Ceramic Table Lamp', 'home-living', 'new-table-lamp.webp', 3400, 4200, 28, 'DH'],
            [$delta, 'Family Cookware Set', 'home-living', 'featured-cookware.webp', 10900, null, 14, 'DH'],
            [$delta, 'Espresso Coffee Maker', 'home-living', 'featured-coffee-maker.webp', 9400, 12900, 9, 'DH'],
            [$delta, 'Linen Sofa 3-Seater', 'home-living', 'featured-sofa.webp', 74900, null, 3, 'DH'],
            [$delta, 'Gentle Face Cream', 'beauty', 'new-face-cream.webp', 2600, null, 80, 'DH'],
            [$delta, 'Signature Perfume', 'beauty', 'best-perfume.webp', 5600, 7000, 42, 'DH'],
        ];

        $seeded = [];

        foreach ($products as $index => [$store, $name, $categorySlug, $image, $priceMinor, $compareAtMinor, $stock, $prefix]) {
            $slug = Str::slug($name);

            $product = Product::query()->firstOrNew([
                'vendor_id' => $store->getKey(),
                'slug' => $slug,
            ]);

            if (! $product->exists) {
                $product->public_id = (string) Str::ulid();
            }

            $product->fill([
                'category_id' => $categories[$categorySlug]->getKey(),
                'name' => $name,
                'description' => $name.' from '.$store->name.'.',
                'sku' => $prefix.'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'price_minor' => $priceMinor,
                'compare_at_price_minor' => $compareAtMinor,
                'currency' => 'USD',
                'stock_quantity' => $stock,
                'status' => ProductStatus::Active,
            ])->save();

            $imagePath = public_path('assets/images/catalog/'.$image);

            if ($product->getFirstMedia('images') === null && is_file($imagePath)) {
                $product->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('images');
            }

            $seeded[$slug] = $product;
        }

        $buyer = User::query()->where('email', 'buyer@example.com')->first();

        if ($buyer !== null) {
            $delivered = $this->seedOrder($buyer, $northStar, OrderStatus::Delivered, [
                [$seeded['trail-running-shoes'], 1],
                [$seeded['everyday-hoodie'], 2],
            ], daysAgo: 6);

            $this->seedOrder($buyer, $delta, OrderStatus::Pending, [
                [$seeded['ceramic-table-lamp'], 1],
            ], daysAgo: 0);

            $this->seedReview($buyer, $seeded['trail-running-shoes'], $delivered, 5, 'Great grip', 'Comfortable on long runs and true to size.');
            $this->seedReview($buyer, $seeded['everyday-hoodie'], $delivered, 4, 'Warm and soft', 'Good quality for the price.');
        }

        $this->seedCoupon('SAVE15', CouponType::Percent, percentOff: 15, amountMinor: null, minSubtotalMinor: 5000);
        $this->seedCoupon('FLAT5', CouponType::Fixed, percentOff: null, amountMinor: 500, minSubtotalMinor: 3000);

        $this->seedShippingZone($northStar, 'Alexandria delivery', 'Alexandria', null, 300, 10000);
        $this->seedShippingZone($northStar, 'Everywhere else', null, null, 600, null);
        $this->seedShippingZone($delta, 'Cairo delivery', 'Cairo', null, 400, 15000);
        $this->seedShippingZone($delta, 'Everywhere else', null, null, 700, null);

        $cairoLiving = Vendor::query()->where('slug', 'cairo-living')->first();

        if ($cairoLiving !== null) {
            $this->seedShippingZone($cairoLiving, 'Alexandria delivery', 'Alexandria', null, 250, 8000);
            $this->seedShippingZone($cairoLiving, 'Everywhere else', null, null, 500, null);
        }
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $existing = Category::query()->get()->keyBy('slug')->all();

        foreach ([['Sports', 'sports', 5], ['Grocery', 'grocery', 6]] as [$name, $slug, $sort]) {
            $category = Category::query()->firstOrNew(['slug' => $slug]);

            if (! $category->exists) {
                $category->public_id = (string) Str::ulid();
            }

            $category->fill([
                'name' => $name,
                'is_active' => true,
                'sort_order' => $sort,
            ])->save();

            $existing[$slug] = $category;
        }

        return $existing;
    }

    private function seedStore(string $ownerEmail, string $ownerName, string $storeName, string $slug, string $email): Vendor
    {
        $owner = User::query()->updateOrCreate(
            ['email' => $ownerEmail],
            [
                'name' => $ownerName,
                'password' => Hash::make('password'),
                'account_type' => AccountType::Seller,
            ],
        );
        $owner->forceFill(['email_verified_at' => now()])->save();

        $vendor = Vendor::query()->firstOrNew(['slug' => $slug]);

        if (! $vendor->exists) {
            $vendor->public_id = (string) Str::ulid();
        }

        $vendor->fill([
            'name' => $storeName,
            'email' => $email,
            'status' => VendorStatus::Active,
            'default_currency' => 'USD',
            'created_by_user_id' => $owner->getKey(),
        ])->save();

        $vendor->memberships()->firstOrCreate(
            ['user_id' => $owner->getKey()],
            [
                'status' => VendorMembershipStatus::Active,
                'joined_at' => now(),
            ],
        );

        $permissionContext = app(VendorPermissionContext::class);
        $ownerRole = $permissionContext->run(null, $owner, fn () => Role::findOrCreate('vendor_owner', 'web'));
        $permissionContext->run($vendor->getKey(), $owner, fn () => $owner->assignRole($ownerRole));

        return $vendor;
    }

    /**
     * @param  array<int, array{0: Product, 1: int}>  $lines
     */
    private function seedOrder(User $buyer, Vendor $store, OrderStatus $status, array $lines, int $daysAgo): Order
    {
        $subtotal = 0;

        foreach ($lines as [$product, $quantity]) {
            $subtotal += $product->price_minor * $quantity;
        }

        $order = Order::query()->firstOrNew([
            'user_id' => $buyer->getKey(),
            'vendor_id' => $store->getKey(),
            'status' => $status->value,
            'notes' => 'Demo order',
        ]);

        if (! $order->exists) {
            $order->public_id = (string) Str::ulid();
        }

        $order->fill([
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => $status === OrderStatus::Delivered ? 'paid' : 'pending',
            'currency' => 'USD',
            'subtotal_minor' => $subtotal,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => $subtotal,
            'recipient_name' => 'Demo Buyer',
            'phone' => '+201000000000',
            'country_code' => 'EG',
            'state' => 'Alexandria',
            'city' => 'Alexandria',
            'postal_code' => '21500',
            'address_line_1' => '12 Corniche Road',
            'confirmed_at' => $status === OrderStatus::Delivered ? now()->subDays($daysAgo) : null,
            'shipped_at' => $status === OrderStatus::Delivered ? now()->subDays($daysAgo) : null,
            'delivered_at' => $status === OrderStatus::Delivered ? now()->subDays(max(0, $daysAgo - 2)) : null,
        ])->save();

        if ($order->items()->count() === 0) {
            foreach ($lines as [$product, $quantity]) {
                $order->items()->create([
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price_minor' => $product->price_minor,
                    'line_total_minor' => $product->price_minor * $quantity,
                ]);
            }
        }

        return $order;
    }

    private function seedReview(User $buyer, Product $product, Order $order, int $rating, string $title, string $body): void
    {
        $review = ProductReview::query()->firstOrNew([
            'product_id' => $product->getKey(),
            'user_id' => $buyer->getKey(),
        ]);

        if (! $review->exists) {
            $review->public_id = (string) Str::ulid();
        }

        $review->fill([
            'order_id' => $order->getKey(),
            'rating' => $rating,
            'title' => $title,
            'body' => $body,
            'is_hidden' => false,
        ])->save();
    }

    private function seedCoupon(string $code, CouponType $type, ?int $percentOff, ?int $amountMinor, ?int $minSubtotalMinor): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => $code],
            [
                'public_id' => Coupon::query()->where('code', $code)->value('public_id') ?: (string) Str::ulid(),
                'type' => $type,
                'percent_off' => $percentOff,
                'amount_minor' => $amountMinor,
                'currency' => 'USD',
                'min_subtotal_minor' => $minSubtotalMinor,
                'max_uses' => null,
                'per_user_limit' => null,
                'expires_at' => now()->addDays(90),
                'is_active' => true,
            ],
        );
    }

    private function seedShippingZone(Vendor $store, string $name, ?string $state, ?string $city, int $feeMinor, ?int $freeOverMinor): void
    {
        $zone = ShippingZone::query()->firstOrNew([
            'vendor_id' => $store->getKey(),
            'name' => $name,
        ]);

        if (! $zone->exists) {
            $zone->public_id = (string) Str::ulid();
        }

        $zone->fill([
            'state' => $state,
            'city' => $city,
            'currency' => 'USD',
            'fee_minor' => $feeMinor,
            'free_over_minor' => $freeOverMinor,
            'is_active' => true,
        ])->save();
    }
}
