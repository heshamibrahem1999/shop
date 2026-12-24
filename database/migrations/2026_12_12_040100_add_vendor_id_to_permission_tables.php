<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! config('permission.teams')) {
            throw new RuntimeException(
                'Enable permission.teams and set team_foreign_key to vendor_id before running this migration.'
            );
        }

        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $teamKey = $columnNames['team_foreign_key'] ?? null;
        $roleKey = $columnNames['role_pivot_key'] ?? 'role_id';
        $permissionKey = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $modelKey = $columnNames['model_morph_key'] ?? 'model_id';

        if (empty($tableNames) || $teamKey !== 'vendor_id') {
            throw new RuntimeException('Shop expects the Spatie Teams key to be vendor_id.');
        }

        if (! Schema::hasColumn($tableNames['roles'], $teamKey)) {
            Schema::table($tableNames['roles'], function (Blueprint $table) use ($teamKey): void {
                $table->unsignedBigInteger($teamKey)->nullable()->after('id');
                $table->index($teamKey, 'roles_vendor_id_index');
                $table->dropUnique('roles_name_guard_name_unique');
                $table->unique([$teamKey, 'name', 'guard_name'], 'roles_vendor_id_name_guard_name_unique');
            });
        }

        if (! Schema::hasColumn($tableNames['model_has_permissions'], $teamKey)) {
            Schema::table($tableNames['model_has_permissions'], function (Blueprint $table) use (
                $tableNames,
                $teamKey,
                $permissionKey,
                $modelKey
            ): void {
                // Legacy assignments are moved to sentinel vendor_id=0. This prevents
                // old unscoped permissions from being granted to the first real vendor.
                $table->unsignedBigInteger($teamKey)->default(0);
                $table->index($teamKey, 'model_has_permissions_vendor_id_index');

                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign([$permissionKey]);
                }

                $table->dropPrimary();
                $table->primary(
                    [$teamKey, $permissionKey, $modelKey, 'model_type'],
                    'model_has_permissions_permission_model_type_primary'
                );

                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign($permissionKey)
                        ->references('id')
                        ->on($tableNames['permissions'])
                        ->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasColumn($tableNames['model_has_roles'], $teamKey)) {
            Schema::table($tableNames['model_has_roles'], function (Blueprint $table) use (
                $tableNames,
                $teamKey,
                $roleKey,
                $modelKey
            ): void {
                // Legacy assignments are moved to sentinel vendor_id=0. This prevents
                // old unscoped roles from being granted to the first real vendor.
                $table->unsignedBigInteger($teamKey)->default(0);
                $table->index($teamKey, 'model_has_roles_vendor_id_index');

                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign([$roleKey]);
                }

                $table->dropPrimary();
                $table->primary(
                    [$teamKey, $roleKey, $modelKey, 'model_type'],
                    'model_has_roles_role_model_type_primary'
                );

                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign($roleKey)
                        ->references('id')
                        ->on($tableNames['roles'])
                        ->cascadeOnDelete();
                }
            });
        }

        app('cache')
            ->store(config('permission.cache.store') !== 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        // Intentionally irreversible: existing role assignments cannot be
        // unambiguously mapped back to the pre-team permission model.
    }
};
