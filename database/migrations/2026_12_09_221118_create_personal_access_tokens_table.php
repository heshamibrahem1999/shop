<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * This migration duplicated the earlier Sanctum migration
     * (2026_12_08_024028_create_personal_access_tokens_table.php).
     *
     * Keep this migration file so migration history remains stable, but do not
     * attempt to create or drop the table a second time. The earlier migration
     * is the sole owner of personal_access_tokens.
     */
    public function up(): void
    {
        // Intentionally empty: the canonical Sanctum migration creates the table.
    }

    public function down(): void
    {
        // Intentionally empty: only the canonical migration may drop the table.
    }
};
