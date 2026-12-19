<?php

use App\Support\Database\Guards;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chambers, the doctor's link to each chamber (fees), weekly schedules, chamber holidays and doctor leave.
 * Every table is tenant-owned (exactly one of organization_id / practice_doctor_id is set).
 */
return new class extends Migration
{
    private const TABLES = ['chambers', 'doctor_chambers', 'chamber_schedules', 'chamber_holidays', 'doctor_leaves'];

    public function up(): void
    {
        Schema::create('chambers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $this->tenantColumns($table);
            $table->string('name', 120);
            $table->string('type', 30);
            $table->string('address', 255);
            $table->string('district', 40);
            $table->string('area', 80)->nullable();
            $table->string('serial_phone', 20)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_chambers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $this->tenantColumns($table);
            $table->foreignUuid('doctor_profile_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('chamber_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('fee');
            $table->unsignedInteger('follow_up_fee')->nullable();
            $table->timestamps();

            $table->unique(['doctor_profile_id', 'chamber_id']);
        });

        Schema::create('chamber_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $this->tenantColumns($table);
            $table->foreignUuid('doctor_chamber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('mode', 10)->default('serial');
            $table->unsignedSmallInteger('slot_minutes')->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('online_serials')->nullable();
            $table->timestamps();

            $table->index(['doctor_chamber_id', 'weekday']);
        });

        Schema::create('chamber_holidays', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $this->tenantColumns($table);
            $table->foreignUuid('chamber_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason', 120)->nullable();
            $table->timestamps();

            $table->unique(['chamber_id', 'date']);
        });

        Schema::create('doctor_leaves', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $this->tenantColumns($table);
            $table->foreignUuid('doctor_profile_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 120)->nullable();
            $table->boolean('notify_patients')->default(true);
            $table->timestamps();

            $table->index(['doctor_profile_id', 'starts_on']);
        });

        foreach (self::TABLES as $table) {
            Guards::exactlyOneTenant($table);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Guards::dropExactlyOneTenant($table);
        }

        Schema::dropIfExists('doctor_leaves');
        Schema::dropIfExists('chamber_holidays');
        Schema::dropIfExists('chamber_schedules');
        Schema::dropIfExists('doctor_chambers');
        Schema::dropIfExists('chambers');
    }

    private function tenantColumns(Blueprint $table): void
    {
        $table->foreignUuid('organization_id')->nullable()->constrained()->restrictOnDelete();
        $table->foreignUuid('practice_doctor_id')->nullable()->constrained('doctor_profiles')->restrictOnDelete();
    }
};
