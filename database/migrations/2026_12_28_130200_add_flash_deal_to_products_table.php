<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            // A flash deal is a time-boxed price on the product itself.
            // Whether it applies is decided by comparing the current time
            // with this window, so expiry needs no scheduled job.
            $table->unsignedBigInteger('deal_price_minor')->nullable()->after('compare_at_price_minor');
            $table->timestamp('deal_starts_at')->nullable()->after('deal_price_minor');
            $table->timestamp('deal_ends_at')->nullable()->after('deal_starts_at');

            $table->index(['deal_starts_at', 'deal_ends_at'], 'products_flash_deal_index');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_flash_deal_index');
            $table->dropColumn(['deal_price_minor', 'deal_starts_at', 'deal_ends_at']);
        });
    }
};
