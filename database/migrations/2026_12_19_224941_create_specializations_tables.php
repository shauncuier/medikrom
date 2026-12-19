<?php

use Database\Seeders\SpecializationSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The fixed specialty list (EN/BN) doctors pick from, and which doctor picked which. The list is
     * reference data every environment needs, so the migration seeds it; the seeder is idempotent.
     */
    public function up(): void
    {
        Schema::create('specializations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 64)->unique();
            $table->string('name_en', 100);
            $table->string('name_bn', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('doctor_specializations', function (Blueprint $table) {
            $table->foreignUuid('doctor_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('specialization_id')->constrained()->restrictOnDelete();

            $table->primary(['doctor_profile_id', 'specialization_id']);
        });

        (new SpecializationSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_specializations');
        Schema::dropIfExists('specializations');
    }
};
