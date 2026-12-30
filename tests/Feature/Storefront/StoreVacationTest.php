<?php

namespace Tests\Feature\Storefront;

use App\Application\Ordering\CartService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Vendor\Dashboard as VendorDashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StoreVacationTest extends TestCase
{
    use RefreshDatabase;

    public function test_vacation_mode_hides_products_everywhere_shoppers_look(): void
    {
        [$owner, $vendor, $product] = $this->makeStoreWithProduct();

        $this->get(route('products.index'))->assertOk()->assertSee($product->name);
        $this->get(route('products.show', [$vendor->slug, $product->slug]))->assertOk();

        $vendor->update([
            'vacation_mode' => true,
            'vacation_message' => 'Back after the holidays.',
            'vacation_until' => today()->addDays(5)->toDateString(),
        ]);

        $this->assertTrue($vendor->fresh()->isOnVacation());
        $this->get(route('products.index'))->assertOk()->assertDontSee($product->name);
        $this->get(route('products.show', [$vendor->slug, $product->slug]))->assertNotFound();
        $this->getJson('/api/v1/products')->assertOk()->assertJsonMissing(['name' => $product->name]);

        // The store page itself stays up, with the break banner.
        $this->get(route('store.show', ['slug' => $vendor->slug]))
            ->assertOk()
            ->assertSee('This store is on a break')
            ->assertSee('Back after the holidays.')
            ->assertDontSee($product->name);

        // And nothing from the store can enter a cart.
        $buyer = User::factory()->buyer()->create();
        $this->actingAs($buyer);
        $this->expectException(ValidationException::class);
        app(CartService::class)->add($product->fresh(), 1);
    }

    public function test_store_reopens_when_return_date_passes(): void
    {
        [, $vendor, $product] = $this->makeStoreWithProduct();

        $vendor->update([
            'vacation_mode' => true,
            'vacation_until' => today()->subDay()->toDateString(),
        ]);

        $this->assertFalse($vendor->fresh()->isOnVacation());
        $this->get(route('products.index'))->assertOk()->assertSee($product->name);
    }

    public function test_owner_can_pause_and_reopen_from_dashboard(): void
    {
        [$owner, $vendor] = $this->makeStoreWithProduct();

        Livewire::actingAs($owner)
            ->test(VendorDashboard::class, ['vendor' => $vendor])
            ->set('vacation_mode', true)
            ->set('vacation_message', 'Family break.')
            ->set('vacation_until', today()->addWeek()->toDateString())
            ->call('saveVacation')
            ->assertHasNoErrors();

        $vendor->refresh();
        $this->assertTrue($vendor->isOnVacation());
        $this->assertSame('Family break.', $vendor->vacation_message);

        Livewire::actingAs($owner)
            ->test(VendorDashboard::class, ['vendor' => $vendor])
            ->set('vacation_mode', false)
            ->call('saveVacation')
            ->assertHasNoErrors();

        $vendor->refresh();
        $this->assertFalse($vendor->isOnVacation());
        $this->assertNull($vendor->vacation_message);
        $this->assertNull($vendor->vacation_until);
    }

    public function test_return_date_must_not_be_in_the_past(): void
    {
        [$owner, $vendor] = $this->makeStoreWithProduct();

        Livewire::actingAs($owner)
            ->test(VendorDashboard::class, ['vendor' => $vendor])
            ->set('vacation_mode', true)
            ->set('vacation_until', today()->subDay()->toDateString())
            ->call('saveVacation')
            ->assertHasErrors(['vacation_until']);

        $this->assertFalse($vendor->fresh()->vacation_mode);
    }

    public function test_api_store_carries_vacation_state(): void
    {
        [, $vendor] = $this->makeStoreWithProduct();

        $this->getJson('/api/v1/stores/'.$vendor->slug)
            ->assertOk()
            ->assertJsonPath('data.is_on_vacation', false);

        $vendor->update([
            'vacation_mode' => true,
            'vacation_message' => 'Away.',
            'vacation_until' => today()->addDays(3)->toDateString(),
        ]);

        $this->getJson('/api/v1/stores/'.$vendor->slug)
            ->assertOk()
            ->assertJsonPath('data.is_on_vacation', true)
            ->assertJsonPath('data.vacation_message', 'Away.')
            ->assertJsonPath('data.vacation_until', today()->addDays(3)->toDateString());
    }

    /** @return array{User, Vendor, Product} */
    private function makeStoreWithProduct(): array
    {
        $owner = User::factory()->seller()->create();
        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(
                name: 'Store '.fake()->unique()->numberBetween(1000, 999999),
                slug: 'store-'.fake()->unique()->numberBetween(1000, 999999),
                defaultCurrency: 'EGP',
            ),
        );
        $vendor->update(['status' => VendorStatus::Active]);

        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'name' => 'Product '.fake()->unique()->numberBetween(1000, 999999),
            'price_minor' => 5000,
            'currency' => 'EGP',
            'stock_quantity' => 20,
        ])->fresh(['vendor', 'category']);

        return [$owner, $vendor->fresh(), $product];
    }
}
