<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 64)->unique();
            // percent uses percent_off; fixed uses amount_minor. Both are
            // scoped to one currency, matching how orders are split.
            $table->string('type', 16)->default('percent');
            $table->unsignedTinyInteger('percent_off')->nullable();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->unsignedBigInteger('min_subtotal_minor')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // One usage row per checkout, even when the discount is split
            // across several vendor orders; order_id points at the first
            // discounted order for traceability.
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->char('currency', 3)->default('EGP');
            $table->timestamps();

            $table->index(['coupon_id', 'user_id'], 'coupon_usages_coupon_user_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('discount_minor')->default(0)->after('shipping_minor');
            $table->string('coupon_code', 64)->nullable()->after('discount_minor');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['discount_minor', 'coupon_code']);
        });

        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupons');
    }
};
