<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The delivered order that entitled the buyer to review.
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150)->nullable();
            $table->text('body');
            $table->boolean('is_hidden')->default(false)->index();
            $table->timestamps();

            $table->unique(['product_id', 'user_id'], 'product_reviews_product_user_unique');
            $table->index(['product_id', 'is_hidden', 'created_at'], 'product_reviews_listing_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
