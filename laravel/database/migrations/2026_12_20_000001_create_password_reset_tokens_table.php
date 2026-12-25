<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_reset_tokens')) {
            if (! Schema::hasColumns('password_reset_tokens', ['email', 'token', 'created_at'])) {
                throw new RuntimeException('Review the existing reset token schema before proceeding.');
            }
            return;
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Forward-only migration. The schema may predate this release.');
    }
};
