<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Blueprint;
use Illuminate\Database\Eloquent\Factory;
use Illuminate\Support\Facades\Schema;

class CreateAnnouncementsTable extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('title', 200);
            $table->text('content');
            $table->enum('target_roles', ['all', 'student', 'parent', 'teacher'])->default('all');
            $table->enum('priority', ['Low', 'Normal', 'High', 'Urgent'])->default('Normal');
            $table->boolean('is_active')->default(true);
            $table->datetime('start_date')->default(current_timestamp());
            $table->datetime('end_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
            $table->index(['school_id', 'target_roles']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
}