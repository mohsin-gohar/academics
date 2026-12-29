<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clerk_identity_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('issuer', 255);
            $table->string('subject', 128);
            // Case-sensitive issuer+subject digest even on case-insensitive MySQL collations.
            $table->char('identity_key', 64)->unique();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('clerk_session_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clerk_identity_link_id')->constrained()->restrictOnDelete();
            // Only one local session exchange is permitted per provider session.
            $table->char('session_key', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clerk_session_grants');
        Schema::dropIfExists('clerk_identity_links');
    }
};
