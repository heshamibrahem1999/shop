<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table): void {
            // When the abandoned-cart reminder was last sent for the
            // cart in its current state.
            $table->timestamp('reminder_sent_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('cart_reminders_opt_out')->default(false);
        });

        Schema::table('wishlist_items', function (Blueprint $table): void {
            // Effective price when the item was saved (or last
            // alerted), so a later drop can be spotted.
            $table->unsignedBigInteger('price_at_add_minor')->nullable();
        });

        Schema::create('product_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->foreignId('answered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'is_hidden', 'created_at'], 'questions_product_index');
        });

        Schema::create('search_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('term', 190)->index();
            $table->unsignedInteger('results_count')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['results_count', 'created_at'], 'search_logs_results_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_logs');
        Schema::dropIfExists('product_questions');

        Schema::table('wishlist_items', function (Blueprint $table): void {
            $table->dropColumn('price_at_add_minor');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('cart_reminders_opt_out');
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->dropColumn('reminder_sent_at');
        });
    }
};
