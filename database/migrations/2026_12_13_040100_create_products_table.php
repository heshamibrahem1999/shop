<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 190);
            $table->string('slug', 200);
            $table->text('description')->nullable();
            $table->string('sku', 64)->nullable();
            $table->unsignedBigInteger('price_minor');
            $table->unsignedBigInteger('compare_at_price_minor')->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->string('status', 24)->default('draft')->index();
            $table->timestamps();

            $table->unique(['vendor_id', 'slug'], 'products_vendor_slug_unique');
            $table->unique(['vendor_id', 'sku'], 'products_vendor_sku_unique');
            $table->index(['status', 'category_id', 'created_at'], 'products_public_listing_index');
            $table->index(['vendor_id', 'status'], 'products_vendor_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
