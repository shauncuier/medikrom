<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The time of the last wrong password: failures older than the lockout window no longer count,
     * the same as for unknown identifiers (App\Domain\Auth\Lockout).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_failed_at')->nullable()->after('failed_logins');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_failed_at');
        });
    }
};
