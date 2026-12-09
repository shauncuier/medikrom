<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Minimal doctor profile for onboarding (SPEC-workspaces): Bangla name, BMDC number, main
     * specialty and the practice's own name. `bmdc_key` is the number reduced to letters and digits,
     * so "A-12345" and "a 12345" cannot both be registered.
     */
    public function up(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('display_name');
            $table->string('bmdc_number', 32)->nullable()->after('name_bn');
            $table->string('bmdc_key', 32)->nullable()->unique()->after('bmdc_number');
            $table->string('specialty', 100)->nullable()->after('bmdc_key');
            $table->string('practice_name', 60)->nullable()->after('specialty');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->dropUnique(['bmdc_key']);
            $table->dropColumn(['name_bn', 'bmdc_number', 'bmdc_key', 'specialty', 'practice_name']);
        });
    }
};
