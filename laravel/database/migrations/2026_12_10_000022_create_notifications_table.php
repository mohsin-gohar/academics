<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('title')->nullable();
            $table->text('message');
            $table->string('icon')->default('fa-bell');
            $table->string('color')->default('primary');
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->on('cascade');
            $table->foreign('user_id')->references('id')->on('users')->on('cascade');

            $table->index(['user_id', 'is_read']);
            $table->index(['school_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};