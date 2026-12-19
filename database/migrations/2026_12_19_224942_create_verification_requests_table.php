<?php

use App\Support\Database\Guards;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A doctor's verification documents and their review (F4, F14). Platform-level: no workspace
     * column; admins read rows inside Tenancy::system(), the doctor through the policy. `documents`
     * maps a slot (bmdc_certificate, nid_front, …) to a file_assets id.
     */
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('doctor_profile_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->json('documents');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
            $table->index(['doctor_profile_id', 'created_at']);
        });

        // At most one draft or submitted request per doctor: uploads and submits race on it.
        Guards::partialUnique('verification_requests', 'verification_requests_one_open', ['doctor_profile_id'], "status IN ('draft', 'submitted')");
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
    }
};
