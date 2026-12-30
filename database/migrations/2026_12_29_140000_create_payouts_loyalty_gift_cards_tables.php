<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->decimal('commission_percent', 5, 2)->default(10)->after('default_currency');
        });

        Schema::table('orders', function (Blueprint $table): void {
            // Coupon discount stays in discount_minor; loyalty points
            // and gift cards are tracked separately because the
            // marketplace, not the store, funds them.
            $table->unsignedBigInteger('loyalty_discount_minor')->default(0)->after('discount_minor');
            $table->unsignedInteger('loyalty_points')->default(0)->after('loyalty_discount_minor');
            $table->unsignedBigInteger('gift_card_discount_minor')->default(0)->after('loyalty_points');
            $table->string('gift_card_code', 64)->nullable()->after('gift_card_discount_minor');
        });

        Schema::create('vendor_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_return_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payout_request_id')->nullable();
            // earning, commission, payout, earning_reversal,
            // commission_reversal.
            $table->string('type', 32)->index();
            $table->char('currency', 3);
            // Signed: earnings positive, commission and payouts negative.
            $table->bigInteger('amount_minor');
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['order_return_id', 'type'], 'vendor_ledger_return_type_unique');
            $table->index(['vendor_id', 'currency', 'created_at'], 'vendor_ledger_vendor_currency_index');
        });

        Schema::create('payout_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            // pending, approved, paid, rejected.
            $table->string('status', 24)->default('pending')->index();
            $table->string('note', 255)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status', 'created_at'], 'payouts_vendor_status_index');
        });

        Schema::table('vendor_ledger_entries', function (Blueprint $table): void {
            $table->foreign('payout_request_id')
                ->references('id')
                ->on('payout_requests')
                ->nullOnDelete();
        });

        Schema::create('loyalty_point_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // earn, redeem, redeem_refund, adjust.
            $table->string('type', 24)->index();
            $table->bigInteger('points');
            $table->timestamp('expires_at')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'type'], 'loyalty_order_type_unique');
            $table->index(['user_id', 'created_at'], 'loyalty_user_created_index');
        });

        Schema::create('gift_cards', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 64)->unique();
            $table->char('currency', 3);
            $table->unsignedBigInteger('initial_balance_minor');
            $table->unsignedBigInteger('balance_minor');
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gift_card_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // redeem, refund, adjust.
            $table->string('type', 24)->index();
            // Signed change to the card balance.
            $table->bigInteger('amount_minor');
            $table->unsignedBigInteger('balance_after_minor');
            $table->timestamps();

            $table->unique(['gift_card_id', 'order_id', 'type'], 'gift_card_tx_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('loyalty_point_entries');

        Schema::table('vendor_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['payout_request_id']);
        });
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('vendor_ledger_entries');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'loyalty_discount_minor',
                'loyalty_points',
                'gift_card_discount_minor',
                'gift_card_code',
            ]);
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn('commission_percent');
        });
    }
};
