<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // classes table (independent check — never skip other tables because this one exists)
        if (! Schema::hasTable('classes')) {
            Schema::create('classes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                // School-scoped uniqueness: the same class_code can exist in different schools.
                $table->string('class_code', 20);
                $table->string('class_name', 150);
                $table->text('description')->nullable();
                $table->unsignedInteger('capacity')->default(0);
                $table->string('room', 100)->nullable();
                $table->enum('status', ['Active', 'Inactive'])->default('Active');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                $table->unique(['school_id', 'class_code']);
                $table->index(['school_id']);
            });
        }

        // sections table (independent check)
        if (! Schema::hasTable('sections')) {
            Schema::create('sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
                $table->string('section_code', 20);
                $table->string('section_name', 100);
                $table->unsignedInteger('capacity')->nullable();
                $table->string('room', 100)->nullable();
                $table->text('schedule')->nullable();
                $table->timestamps();
                $table->unique(['school_id', 'section_code']);
                $table->index(['school_id']);
                $table->index(['class_id']);
            });
        }

        // subjects table (independent check)
        if (! Schema::hasTable('subjects')) {
            Schema::create('subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                // School-scoped uniqueness: the same subject_code can exist in different schools.
                $table->string('subject_code', 20);
                $table->string('subject_name', 150);
                $table->text('description')->nullable();
                $table->unsignedInteger('credits')->default(1);
                $table->enum('status', ['Active', 'Inactive'])->default('Active');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                $table->unique(['school_id', 'subject_code']);
                $table->index(['school_id']);
            });
        }

        // examinations table (independent check)
        if (! Schema::hasTable('examinations')) {
            Schema::create('examinations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('class_id')->nullable()->constrained('classes')->onDelete('set null');
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->onDelete('set null');
                $table->date('exam_date');
                $table->string('title', 200);
                $table->decimal('max_marks', 6, 2);
                $table->enum('status', ['Scheduled', 'Completed', 'Cancelled'])->default('Scheduled');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                $table->index(['school_id']);
            });
        }

        // grades table (independent check)
        if (! Schema::hasTable('grades')) {
            Schema::create('grades', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('exam_id')->nullable()->constrained('examinations')->onDelete('set null');
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->onDelete('set null');
                $table->string('grade', 10);
                $table->decimal('points', 5, 2)->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
                $table->unique(['student_id', 'exam_id', 'subject_id']);
                $table->index(['school_id']);
            });
        }

        // results table (independent check)
        if (! Schema::hasTable('results')) {
            Schema::create('results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('exam_id')->nullable()->constrained('examinations')->onDelete('set null');
                $table->decimal('total_marks', 6, 2)->nullable();
                $table->string('grade', 10)->nullable();
                $table->unsignedInteger('rank')->nullable();
                $table->text('comments')->nullable();
                $table->boolean('published')->default(0);
                $table->timestamps();
                $table->index(['school_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('classes');
    }
};
