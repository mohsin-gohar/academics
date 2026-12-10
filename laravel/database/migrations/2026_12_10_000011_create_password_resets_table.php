<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255);
            $table->string('token_hash', 64);
            $table->dateTime('expires_at');
            $table->boolean('used')->default(0);
            $table->timestamps();
            $table->index(['token_hash']);
            $table->index(['email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_resets');
    }
};
