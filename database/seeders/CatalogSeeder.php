<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->seedCategories();
        $vendor = $this->seedVendor();

        $products = [
            // name, category slug, image, price, compare-at price, stock
            ['Wireless Headphones', 'electronics', 'flash-headphones.webp', 6000, 10000, 40],
            ['Samsung Phone', 'electronics', 'flash-samsung-phone.webp', 100000, 149900, 12],
            ['White T-shirt', 'fashion', 'flash-white-shirt.webp', 1000, 2000, 120],
            ['iPhone 15', 'electronics', 'best-iphone-15.webp', 99900, null, 8],
            ['Running Shoes', 'fashion', 'best-running-shoes.webp', 7500, null, 55],
            ['Smartwatch', 'electronics', 'best-smartwatch.webp', 12900, null, 30],
            ["Men's Perfume", 'beauty', 'best-perfume.webp', 4900, null, 70],
            ['Hoodie', 'fashion', 'new-hoodie.webp', 3900, null, 85],
            ['Noise Headphones', 'electronics', 'new-headphones.webp', 8900, null, 25],
            ['Table Lamp', 'home-living', 'new-table-lamp.webp', 2900, null, 45],
            ['Face Cream', 'beauty', 'new-face-cream.webp', 2400, null, 90],
            ['Smart TV 55"', 'electronics', 'featured-tv.webp', 54900, 69900, 6],
            ['Coffee Maker', 'home-living', 'featured-coffee-maker.webp', 7900, 9900, 35],
            ['Sofa 3-Seater', 'home-living', 'featured-sofa.webp', 69900, 89900, 4],
            ['Wireless Earbuds', 'electronics', 'featured-earbuds.webp', 4900, 7900, 60],
            ['Office Chair', 'home-living', 'featured-office-chair.webp', 14900, 19900, 18],
            ['Cookware Set', 'home-living', 'featured-cookware.webp', 9900, 14900, 22],
        ];

        foreach ($products as $index => [$name, $categorySlug, $image, $priceMinor, $compareAtMinor, $stock]) {
            $slug = Str::slug($name);

            $product = Product::query()->firstOrNew([
                'vendor_id' => $vendor->getKey(),
                'slug' => $slug,
            ]);

            if (! $product->exists) {
                $product->public_id = (string) Str::ulid();
            }

            $product->fill([
                'category_id' => $categories[$categorySlug]->getKey(),
                'name' => $name,
                'description' => $name.' from '.$vendor->name.'.',
                'sku' => 'CL-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'price_minor' => $priceMinor,
                'compare_at_price_minor' => $compareAtMinor,
                'currency' => 'USD',
                'stock_quantity' => $stock,
                'status' => ProductStatus::Active,
            ])->save();

            // One running flash deal so the homepage section and deal
            // pricing can be tried right after seeding.
            if ($slug === 'wireless-headphones') {
                $product->forceFill([
                    'deal_price_minor' => 4500,
                    'deal_starts_at' => now()->subHour(),
                    'deal_ends_at' => now()->addDays(2),
                ])->save();
            }

            $imagePath = public_path('assets/images/catalog/'.$image);

            if ($product->getFirstMedia('images') === null && is_file($imagePath)) {
                $product->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('images');
            }
        }
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $definitions = [
            ['Fashion', 'fashion', 'assets/images/catalog/category-fashion.webp'],
            ['Electronics', 'electronics', 'assets/images/catalog/category-electronics.webp'],
            ['Home & Living', 'home-living', 'assets/images/catalog/category-home-living.webp'],
            ['Beauty', 'beauty', 'assets/images/catalog/category-beauty.webp'],
        ];

        $categories = [];

        foreach ($definitions as $index => [$name, $slug, $imagePath]) {
            $category = Category::query()->firstOrNew(['slug' => $slug]);

            if (! $category->exists) {
                $category->public_id = (string) Str::ulid();
            }

            $category->fill([
                'name' => $name,
                'image_path' => $imagePath,
                'is_active' => true,
                'sort_order' => $index + 1,
            ])->save();

            $categories[$slug] = $category;
        }

        return $categories;
    }

    private function seedVendor(): Vendor
    {
        $owner = User::query()->where('email', 'test@example.com')->first();

        $vendor = Vendor::query()->firstOrNew(['slug' => 'cairo-living']);

        if (! $vendor->exists) {
            $vendor->public_id = (string) Str::ulid();
        }

        $vendor->fill([
            'name' => 'Cairo Living',
            'email' => 'hello@cairoliving.example',
            'status' => VendorStatus::Active,
            'default_currency' => 'USD',
            'created_by_user_id' => $owner?->getKey(),
        ])->save();

        if ($owner !== null) {
            $vendor->memberships()->firstOrCreate(
                ['user_id' => $owner->getKey()],
                [
                    'status' => VendorMembershipStatus::Active,
                    'joined_at' => now(),
                ],
            );

            $permissionContext = app(VendorPermissionContext::class);

            $ownerRole = $permissionContext->run(
                null,
                $owner,
                fn () => Role::findOrCreate('vendor_owner', 'web'),
            );

            $permissionContext->run(
                $vendor->getKey(),
                $owner,
                fn () => $owner->assignRole($ownerRole),
            );
        }

        return $vendor;
    }
}
