<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Full doctor profile (SPEC-doctor-profile): qualifications and languages as JSON lists, short
     * bios, photo and signature files, and the verification status shown on Settings → Verification.
     */
    public function up(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->json('qualifications')->nullable()->after('specialty');
            $table->string('bio_en', 500)->nullable()->after('qualifications');
            $table->string('bio_bn', 500)->nullable()->after('bio_en');
            $table->json('languages')->nullable()->after('bio_bn');
            $table->foreignUuid('photo_file_id')->nullable()->after('languages')->constrained('file_assets')->nullOnDelete();
            $table->foreignUuid('signature_file_id')->nullable()->after('photo_file_id')->constrained('file_assets')->nullOnDelete();
            $table->string('verification_status', 20)->default('not_submitted')->after('signature_file_id');
            $table->timestamp('verified_at')->nullable()->after('verification_status');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->dropForeign(['photo_file_id']);
            $table->dropForeign(['signature_file_id']);
            $table->dropColumn(['qualifications', 'bio_en', 'bio_bn', 'languages', 'photo_file_id', 'signature_file_id', 'verification_status', 'verified_at']);
        });
    }
};
