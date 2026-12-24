<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->nullable();
            $table->string('recipient_name', 150);
            $table->string('phone', 32);
            $table->char('country_code', 2);
            $table->string('state', 120)->nullable();
            $table->string('city', 120);
            $table->string('postal_code', 24)->nullable();
            $table->string('address_line_1', 255);
            $table->string('address_line_2', 255)->nullable();
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default_shipping'], 'addresses_user_shipping_default_index');
            $table->index(['user_id', 'is_default_billing'], 'addresses_user_billing_default_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
