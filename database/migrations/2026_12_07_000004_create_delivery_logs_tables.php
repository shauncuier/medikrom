<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Delivery logs never hold a message body or a raw phone number or email address.
     * Platform-level: a row carries a workspace only when sent inside one.
     */
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('notification_id');
            $table->string('event', 64);
            $table->string('recipient_hash', 64);
            $table->string('recipient_last4', 4);
            $table->string('locale', 2);
            $table->unsignedTinyInteger('segments');
            $table->string('provider', 32)->nullable();
            $table->string('provider_message_id', 128)->nullable();
            $table->string('status', 16);
            $table->string('error_code', 64)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->uuid('organization_id')->nullable();
            $table->uuid('practice_doctor_id')->nullable();
            $table->timestamps();

            $table->unique(['notification_id', 'recipient_hash']);
            $table->index(['event', 'created_at']);
            $table->index(['recipient_hash', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['practice_doctor_id', 'created_at']);
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('notification_id');
            $table->string('event', 64);
            $table->string('recipient_hash', 64);
            $table->string('recipient_domain');
            $table->string('locale', 2);
            $table->string('provider_message_id')->nullable();
            $table->string('status', 16);
            $table->string('error_code', 64)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->uuid('organization_id')->nullable();
            $table->uuid('practice_doctor_id')->nullable();
            $table->timestamps();

            $table->unique(['notification_id', 'recipient_hash']);
            $table->index(['event', 'created_at']);
            $table->index(['recipient_hash', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['practice_doctor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('sms_logs');
    }
};
