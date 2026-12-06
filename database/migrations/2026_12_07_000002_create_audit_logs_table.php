<?php

use App\Support\Database\Guards;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('action', 64);
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            // No foreign keys on the workspace columns: an audit row must outlive its workspace.
            $table->uuid('organization_id')->nullable();
            $table->uuid('practice_doctor_id')->nullable();
            $table->string('entity_type', 64)->nullable();
            $table->string('entity_id', 64)->nullable();
            $table->jsonb('metadata');
            $table->string('ip_hash', 64)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->dateTime('created_at');

            $table->index(['action', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['practice_doctor_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });

        Guards::appendOnly('audit_logs', ['actor_user_id']);
    }

    public function down(): void
    {
        Guards::dropAppendOnly('audit_logs');
        Schema::dropIfExists('audit_logs');
    }
};
