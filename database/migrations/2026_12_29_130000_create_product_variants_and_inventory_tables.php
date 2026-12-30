<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_option_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'name'], 'option_groups_product_name_unique');
        });

        Schema::create('product_option_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_option_group_id')->constrained()->cascadeOnDelete();
            $table->string('value', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_option_group_id', 'value'], 'option_values_group_value_unique');
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 64)->nullable();
            // Absolute price when set; otherwise the product price plus
            // the delta below (the delta may be negative).
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->bigInteger('price_delta_minor')->default(0);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            // Sorted option value ids joined with dashes, so each
            // combination exists at most once per product.
            $table->string('option_signature', 190)->default('');
            $table->timestamps();

            $table->unique(['product_id', 'option_signature'], 'variants_product_signature_unique');
            $table->index(['product_id', 'is_active'], 'variants_product_active_index');
        });

        Schema::create('product_variant_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_value_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(
                ['product_variant_id', 'product_option_value_id'],
                'variant_values_unique',
            );
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->unique(
                ['cart_id', 'product_id', 'product_variant_id'],
                'cart_items_cart_product_variant_unique',
            );
        });

        // Separate step: on MySQL/MariaDB the old unique index is the
        // one backing the cart_id foreign key, so it can only be
        // dropped after its replacement above exists.
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropUnique('cart_items_cart_product_unique');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->nullOnDelete();
            // Snapshot such as "Size: Large · Color: Red" so the order
            // stays readable after options are renamed or removed.
            $table->string('variant_label', 255)->nullable()->after('product_sku');
        });

        Schema::table('order_return_items', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained()
                ->nullOnDelete();
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // order, cancel, return or manual.
            $table->string('type', 24)->index();
            $table->bigInteger('quantity_delta');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'created_at'], 'inventory_vendor_created_index');
            $table->index(['product_id', 'created_at'], 'inventory_product_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');

        Schema::table('order_return_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_variant_id');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('variant_label');
            $table->dropConstrainedForeignId('product_variant_id');
        });

        // Restore the original unique first so the cart_id foreign key
        // keeps an index on MySQL/MariaDB while the variant one goes.
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unique(['cart_id', 'product_id'], 'cart_items_cart_product_unique');
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropUnique('cart_items_cart_product_variant_unique');
            $table->dropConstrainedForeignId('product_variant_id');
        });

        Schema::dropIfExists('product_variant_values');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_option_values');
        Schema::dropIfExists('product_option_groups');
    }
};
