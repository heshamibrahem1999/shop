<?php

namespace Tests\Feature\Catalog;

use App\Application\Catalog\InventoryService;
use App\Application\Catalog\ProductVariantService;
use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Returns\OrderReturnService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\InventoryMovement;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Livewire\Storefront\AddToCart;
use App\Livewire\Vendor\Inventory\Index as VendorInventory;
use App\Livewire\Vendor\Products\Variants as VendorVariants;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductVariantsInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_pricing_absolute_delta_and_flash_deal(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();

        // Small: product price 1000 + delta 0. Large: absolute 1500.
        $this->assertSame(1000, $small->effectivePriceMinor());
        $this->assertSame(1500, $large->effectivePriceMinor());
        $this->assertSame('Size: Large', $large->label());

        $product->forceFill([
            'deal_price_minor' => 800,
            'deal_starts_at' => now()->subHour(),
            'deal_ends_at' => now()->addHour(),
        ])->save();
        $small->setRelation('product', $product->fresh());
        $large->setRelation('product', $product->fresh());

        // The 200 flash saving comes off both variant prices.
        $this->assertSame(800, $small->effectivePriceMinor());
        $this->assertSame(1300, $large->effectivePriceMinor());
    }

    public function test_cart_requires_a_variant_and_tracks_each_variant_separately(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();
        $this->actingAs($buyer);
        $cart = app(CartService::class);

        try {
            $cart->add($product, 1);
            $this->fail('Adding a variant product without a variant should fail.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $cart->add($product, 2, $small);
        $cart->add($product, 1, $large);

        $lines = $cart->lines()->keyBy(fn ($line) => $line->variant->getKey());
        $this->assertSame(2, $lines[$small->getKey()]->quantity);
        $this->assertSame(2000, $lines[$small->getKey()]->lineTotalMinor());
        $this->assertSame(1500, $lines[$large->getKey()]->lineTotalMinor());
        $this->assertSame(['EGP' => 3500], $cart->totalsByCurrency());

        // Variant stock is the limit, not the product total.
        $this->expectException(ValidationException::class);
        $cart->add($product, 2, $large);
    }

    public function test_guest_variant_cart_merges_on_login(): void
    {
        [$product, $small] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();

        app(CartService::class)->add($product, 2, $small);
        app(CartService::class)->mergeGuestCartInto($buyer);

        $this->actingAs($buyer);
        $line = app(CartService::class)->lines()->first();
        $this->assertSame($small->getKey(), $line->variant->getKey());
        $this->assertSame(2, $line->quantity);
    }

    public function test_checkout_snapshots_variant_and_decrements_variant_stock_with_ledger(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $this->actingAs($buyer);

        app(CartService::class)->add($product, 2, $large);
        $orders = app(PlaceOrderAction::class)->execute($buyer, $address);

        $item = $orders->first()->items->first();
        $this->assertSame('Size: Large', $item->variant_label);
        $this->assertSame('TEE-L', $item->product_sku);
        $this->assertSame(1500, $item->unit_price_minor);
        $this->assertSame(3000, $orders->first()->subtotal_minor);

        $this->assertSame(0, $large->fresh()->stock_quantity);
        $this->assertSame(5, $small->fresh()->stock_quantity);
        // Product stock mirrors the variant total.
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $movement = InventoryMovement::query()->where('type', 'order')->first();
        $this->assertNotNull($movement);
        $this->assertSame(-2, $movement->quantity_delta);
        $this->assertSame(0, $movement->stock_after);
        $this->assertSame($large->getKey(), $movement->product_variant_id);
        $this->assertSame($orders->first()->getKey(), $movement->order_id);
    }

    public function test_checkout_oversell_on_variant_rolls_back(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $this->actingAs($buyer);

        app(CartService::class)->add($product, 2, $large);
        $large->forceFill(['stock_quantity' => 1])->save();

        try {
            app(PlaceOrderAction::class)->execute($buyer, $address);
            $this->fail('Overselling a variant should fail.');
        } catch (InsufficientStockException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $large->fresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_products_without_variants_behave_as_before_and_record_ledger(): void
    {
        $product = $this->makeProduct(stock: 4, priceMinor: 700);
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $this->actingAs($buyer);

        app(CartService::class)->add($product, 3);
        $orders = app(PlaceOrderAction::class)->execute($buyer, $address);

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertNull($orders->first()->items->first()->variant_label);

        // Cancelling puts the units back and records both movements.
        app(UpdateOrderStatusAction::class)->execute($orders->first(), OrderStatus::Cancelled);

        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertSame(
            ['order', 'cancel'],
            InventoryMovement::query()->orderBy('id')->pluck('type')->all(),
        );
        $this->assertSame(
            [-3, 3],
            InventoryMovement::query()->orderBy('id')->pluck('quantity_delta')->all(),
        );
    }

    public function test_received_return_restocks_the_variant(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $this->actingAs($buyer);

        app(CartService::class)->add($product, 1, $large);
        $order = app(PlaceOrderAction::class)->execute($buyer, $address)->first();
        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Confirmed);
        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Shipped);
        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Delivered);

        $returns = app(OrderReturnService::class);
        $return = $returns->request($buyer, $order->fresh('items'), 'Wrong size', [
            $order->items->first()->getKey() => 1,
        ]);
        $returns->approve($return);
        $returns->markReceived($return);

        $this->assertSame(2, $large->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'return',
            'product_variant_id' => $large->getKey(),
            'quantity_delta' => 1,
        ]);
    }

    public function test_manual_adjustment_requires_reason_and_never_goes_negative(): void
    {
        [$product, $small] = $this->makeVariantProduct();
        $owner = $product->vendor->createdBy;
        $inventory = app(InventoryService::class);

        $movement = $inventory->adjust($product, $small, 5, 'New delivery', $owner);
        $this->assertSame(10, $small->fresh()->stock_quantity);
        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertSame('manual', $movement->type);
        $this->assertSame('New delivery', $movement->reason);

        try {
            $inventory->adjust($product, $small, -99, 'Damage', $owner);
            $this->fail('Adjustment below zero should fail.');
        } catch (ValidationException) {
            $this->assertSame(10, $small->fresh()->stock_quantity);
        }

        $this->expectException(ValidationException::class);
        $inventory->adjust($product, $small, 1, '  ', $owner);
    }

    public function test_vendor_manages_options_and_generates_combinations(): void
    {
        $product = $this->makeProduct(stock: 0, priceMinor: 1000);
        $owner = $product->vendor->createdBy;
        $this->actingAs($owner);

        $component = Livewire::test(VendorVariants::class, [
            'vendor' => $product->vendor,
            'product' => $product,
        ])
            ->set('new_group_name', 'Size')
            ->call('addGroup');

        $group = $product->optionGroups()->first();
        $component->set('new_values.'.$group->getKey(), 'Small')->call('addValue', $group->getKey())
            ->set('new_values.'.$group->getKey(), 'Large')->call('addValue', $group->getKey())
            ->call('generate')
            ->assertSee('Size: Small')
            ->assertSee('Size: Large');

        $this->assertSame(2, $product->variants()->count());

        // Generating again does not duplicate combinations.
        $component->call('generate');
        $this->assertSame(2, $product->variants()->count());

        $variant = $product->variants()->first();
        $component->set('variant_edits.'.$variant->getKey().'.stock', 7)
            ->set('variant_edits.'.$variant->getKey().'.delta', '2.50')
            ->call('saveVariant', $variant->getKey());

        $this->assertSame(7, $variant->fresh()->stock_quantity);
        $this->assertSame(250, $variant->fresh()->price_delta_minor);
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'manual',
            'product_variant_id' => $variant->getKey(),
            'quantity_delta' => 7,
        ]);
    }

    public function test_variant_and_inventory_pages_are_tenant_isolated(): void
    {
        [$product] = $this->makeVariantProduct();
        $outsider = User::factory()->seller()->create();
        $this->actingAs($outsider);

        Livewire::test(VendorVariants::class, [
            'vendor' => $product->vendor,
            'product' => $product,
        ])->assertForbidden();

        Livewire::test(VendorInventory::class, ['vendor' => $product->vendor])
            ->assertForbidden();

        $this->get(route('vendor.inventory.index', ['vendor' => $product->vendor->public_id]))
            ->assertForbidden();
    }

    public function test_inventory_page_adjusts_stock_and_shows_ledger(): void
    {
        [$product, $small] = $this->makeVariantProduct();
        $owner = $product->vendor->createdBy;
        $this->actingAs($owner);

        Livewire::test(VendorInventory::class, ['vendor' => $product->vendor])
            ->assertSee($product->name)
            ->set('target', 'variant:'.$small->getKey())
            ->set('adjustment', -2)
            ->set('reason', 'Damaged units')
            ->call('adjust')
            ->assertSee('Damaged units');

        $this->assertSame(3, $small->fresh()->stock_quantity);
    }

    public function test_product_page_picker_updates_price_and_stock(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $largeValueId = $large->optionValues->first()->getKey();
        $groupId = $product->optionGroups()->first()->getKey();

        Livewire::test(AddToCart::class, ['product' => $product])
            ->assertSee('Size')
            ->set('selectedOptions.'.$groupId, $largeValueId)
            ->assertSee($large->formattedEffectivePrice())
            ->assertSee('2 in stock')
            ->call('add')
            ->assertRedirect(route('cart.index'));

        $line = app(CartService::class)->lines()->first();
        $this->assertSame($large->getKey(), $line->variant->getKey());
    }

    public function test_api_product_detail_includes_variants_and_cart_accepts_variant(): void
    {
        [$product, $small, $large] = $this->makeVariantProduct();
        $buyer = User::factory()->buyer()->create();
        $token = $buyer->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/products/'.$product->public_id)
            ->assertOk()
            ->assertJsonPath('data.has_variants', true)
            ->assertJsonPath('data.option_groups.0.name', 'Size')
            ->assertJsonCount(2, 'data.variants');

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->public_id,
                'variant_id' => $large->public_id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.items.0.variant.label', 'Size: Large')
            ->assertJsonPath('data.items.0.line_total_minor', 1500);

        // Without a variant the API refuses variant products.
        $this->withToken($token)
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->public_id,
                'quantity' => 1,
            ])
            ->assertUnprocessable();
    }

    /**
     * @return array{Product, ProductVariant, ProductVariant}
     */
    private function makeVariantProduct(): array
    {
        $product = $this->makeProduct(stock: 7, priceMinor: 1000);
        $group = $product->optionGroups()->create(['name' => 'Size']);
        $smallValue = $group->values()->create(['value' => 'Small']);
        $largeValue = $group->values()->create(['value' => 'Large']);

        app(ProductVariantService::class)->generateCombinations($product);

        $small = $product->variants()
            ->where('option_signature', (string) $smallValue->getKey())->firstOrFail();
        $large = $product->variants()
            ->where('option_signature', (string) $largeValue->getKey())->firstOrFail();

        $small->forceFill(['sku' => 'TEE-S', 'stock_quantity' => 5])->save();
        $large->forceFill([
            'sku' => 'TEE-L',
            'price_minor' => 1500,
            'stock_quantity' => 2,
        ])->save();
        app(InventoryService::class)->syncProductStock($product);

        return [
            $product->fresh(['vendor', 'category']),
            $small->fresh(['optionValues.group']),
            $large->fresh(['optionValues.group']),
        ];
    }

    private function makeProduct(int $stock, int $priceMinor): Product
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

        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
        ])->fresh(['vendor', 'category']);
    }
}
