<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wave 1 repair (Issue 1): the password broker (config/auth.php →
     * 'password_reset_tokens') writes and reads this standard Laravel table,
     * but no migration ever created it — the app only had a custom
     * `password_resets` table with a different schema that the broker never
     * reads. Every forgot-password and password-reset request failed before
     * reaching the controller logic.
     *
     * Additive: safe on fresh databases and existing databases. The legacy
     * `password_resets` table is intentionally left untouched.
     */
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
