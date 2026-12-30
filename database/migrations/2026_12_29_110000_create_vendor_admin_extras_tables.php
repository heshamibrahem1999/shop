<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            // Matched as text against the delivery address: state holds
            // the governorate, city the city. Either may be left empty;
            // a zone with both empty is the store's catch-all rate.
            $table->string('state', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->unsignedBigInteger('free_over_minor')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['vendor_id', 'is_active'], 'shipping_zones_vendor_active_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            // Snapshot of the shipping zone that priced this order, so
            // later zone edits never rewrite order history.
            $table->string('shipping_zone_name', 120)->nullable()->after('shipping_minor');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('low_stock_threshold')->nullable()->after('stock_quantity');
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->unsignedInteger('low_stock_threshold')->nullable();
        });

        Schema::create('admin_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 190)->nullable();
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['actor_id', 'created_at'], 'admin_audit_actor_created_index');
            $table->index(['subject_type', 'subject_id'], 'admin_audit_subject_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');

        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn('low_stock_threshold');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('low_stock_threshold');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('shipping_zone_name');
        });

        Schema::dropIfExists('shipping_zones');
    }
};
