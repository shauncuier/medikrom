<?php

use App\Support\Database\Guards;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_probes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('organization_id')->nullable();
            $table->string('practice_doctor_id')->nullable();
            $table->string('name');
            $table->integer('amount')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Guards::exactlyOneTenant('tenant_probes');
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_probes');
    }
};
