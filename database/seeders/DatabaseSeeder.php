<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        $seller->forceFill(['email_verified_at' => now()])->save();
        $buyer->forceFill(['email_verified_at' => now()])->save();

        $this->call(CatalogSeeder::class);
    }
}
