<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_team_invitations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('email', 254);
            $table->string('role', 64);
            // Only the hash is stored; the plain token travels in the
            // invitation email's registration link.
            $table->string('token_hash', 64)->unique();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'email'], 'vendor_team_invitations_vendor_email_index');
            $table->index(['email', 'accepted_at'], 'vendor_team_invitations_email_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_team_invitations');
    }
};
