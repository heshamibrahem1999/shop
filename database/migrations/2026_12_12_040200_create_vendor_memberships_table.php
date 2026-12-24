<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('active');
            $table->foreignId('invited_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'user_id'], 'vendor_memberships_vendor_user_unique');
            $table->index(['user_id', 'status'], 'vendor_memberships_user_status_index');
            $table->index(['vendor_id', 'status'], 'vendor_memberships_vendor_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_memberships');
    }
};
