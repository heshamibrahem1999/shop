<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\AccountType;
use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(VendorAccessSeeder::class);

        // Demo seller that owns the seeded Cairo Living store.
        $seller = User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test Seller',
                'password' => Hash::make('password'),
                'account_type' => AccountType::Seller,
            ],
        );

        // Demo buyer for trying the storefront.
        $buyer = User::query()->updateOrCreate(
            ['email' => 'buyer@example.com'],
            [
                'name' => 'Demo Buyer',
                'password' => Hash::make('password'),
                'account_type' => AccountType::Buyer,
            ],
        );

        // Marketplace administrator for the admin panel.
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Shop Admin',
                'password' => Hash::make('password'),
                'account_type' => AccountType::Buyer,
            ],
        );
        $admin->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

        $seller->forceFill(['email_verified_at' => now()])->save();
        $buyer->forceFill(['email_verified_at' => now()])->save();

        $buyer->addresses()->firstOrCreate(
            ['label' => 'Home'],
            [
                // Model events are disabled while seeding, so the public
                // id that HasPublicId normally generates is set here.
                'public_id' => (string) Str::ulid(),
                'recipient_name' => 'Demo Buyer',
                'phone' => '+201000000000',
                'country_code' => 'EG',
                'state' => 'Alexandria',
                'city' => 'Alexandria',
                'postal_code' => '21500',
                'address_line_1' => '12 Corniche Road',
                'is_default_shipping' => true,
                'is_default_billing' => true,
            ],
        );

        // Demo coupon for trying checkout discounts. Catalog prices are
        // in USD, so the coupon is scoped to USD orders.
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'public_id' => Coupon::query()->where('code', 'WELCOME10')->value('public_id') ?: (string) Str::ulid(),
                'type' => CouponType::Percent,
                'percent_off' => 10,
                'amount_minor' => null,
                'currency' => 'USD',
                'min_subtotal_minor' => null,
                'max_uses' => null,
                'per_user_limit' => null,
                'expires_at' => now()->addDays(90),
                'is_active' => true,
            ],
        );

        $this->call(CatalogSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
