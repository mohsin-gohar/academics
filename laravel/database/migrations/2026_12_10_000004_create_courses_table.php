<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('course_code', 20);
            $table->string('course_name', 150);
            $table->text('description')->nullable();
            $table->integer('credits')->default(3);
            $table->foreignId('instructor_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('schedule', 100)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('capacity')->default(0);
            $table->enum('status', ['Active', 'Inactive', 'Archived'])->default('Active');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->index(['course_code']);
            $table->index(['status']);
            $table->index(['instructor_id']);
            $table->index(['school_id']);
            $table->unique(['school_id', 'course_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
