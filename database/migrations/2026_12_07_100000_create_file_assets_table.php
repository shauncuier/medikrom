<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('purpose', 64);
            $table->nullableUuidMorphs('owner');
            // Nullable: platform-level files (e.g. doctor verification) belong to no workspace.
            $table->foreignUuid('organization_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('practice_doctor_id')->nullable()->constrained('doctor_profiles')->restrictOnDelete();
            $table->string('disk', 32);
            $table->string('path')->unique();
            $table->string('mime', 128);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->string('scanner', 32);
            $table->dateTime('scanned_at');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['purpose', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_assets');
    }
};
