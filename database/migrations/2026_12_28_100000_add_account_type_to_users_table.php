<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('account_type', 16)->default('buyer')->index()->after('email');
        });

        // Anyone who already belongs to a store is a seller.
        DB::table('users')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('vendor_memberships')
                    ->whereColumn('vendor_memberships.user_id', 'users.id');
            })
            ->update(['account_type' => 'seller']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('account_type');
        });
    }
};
