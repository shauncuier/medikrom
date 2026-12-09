<?php

use App\Support\Database\Guards;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Workspace invitations. The recipient is kept only as an HMAC plus a display hint (last four
     * digits or masked email), the token only as a SHA-256 hash.
     */
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('practice_doctor_id')->nullable()->constrained('doctor_profiles')->cascadeOnDelete();
            $table->string('role');
            $table->string('channel', 10);
            $table->string('recipient_hash', 64);
            $table->string('recipient_hint', 100);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignUuid('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['practice_doctor_id', 'accepted_at', 'revoked_at', 'expires_at'], 'invitations_practice_status_index');
            $table->index(['organization_id', 'accepted_at', 'revoked_at', 'expires_at'], 'invitations_organization_status_index');
        });

        Guards::exactlyOneTenant('invitations');

        // One open invitation per recipient and workspace: inviting again rotates its token.
        Guards::partialUnique('invitations', 'invitations_open_practice_recipient', ['practice_doctor_id', 'recipient_hash'], 'accepted_at IS NULL AND revoked_at IS NULL AND practice_doctor_id IS NOT NULL');
        Guards::partialUnique('invitations', 'invitations_open_organization_recipient', ['organization_id', 'recipient_hash'], 'accepted_at IS NULL AND revoked_at IS NULL AND organization_id IS NOT NULL');
    }

    public function down(): void
    {
        Guards::dropExactlyOneTenant('invitations');
        Schema::dropIfExists('invitations');
    }
};
