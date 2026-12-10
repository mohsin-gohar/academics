<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->onDelete('cascade');
            $table->string('full_name', 100);
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->enum('role', [
                'super_admin', 'school_admin', 'admin',
                'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager',
                'teacher', 'student', 'parent',
            ])->default('student')->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamp('last_login')->nullable();
            $table->string('session_version', 20)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['email']);
            $table->index(['role']);
            $table->index(['is_active']);
            $table->index(['school_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
