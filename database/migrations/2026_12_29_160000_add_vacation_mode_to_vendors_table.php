<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            // Vacation mode pauses selling without changing the store's
            // review status: products leave the public storefront until
            // the owner turns it off or the return date passes.
            $table->boolean('vacation_mode')->default(false)->after('status');
            $table->string('vacation_message')->nullable()->after('vacation_mode');
            $table->date('vacation_until')->nullable()->after('vacation_message');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn(['vacation_mode', 'vacation_message', 'vacation_until']);
        });
    }
};
