<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lab_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('room', 80);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedSmallInteger('capacity');
            $t->boolean('cancelled')->default(false);
            $t->index(['school_id', 'starts_at']);
        });
        Schema::create('lab_bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('slot_id')->constrained('lab_slots')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->unique(['slot_id', 'student_id']);
        });
        Schema::create('student_cvs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->text('summary');
            $t->text('skills');
            $t->text('education');
            $t->text('projects')->nullable();
            $t->unique(['school_id','student_id']);
        });
        Schema::create('career_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('title', 120);
            $t->string('company', 120);
            $t->text('description');
            $t->date('deadline');
            $t->boolean('closed')->default(false);
            $t->index(['school_id','deadline']);
        });
        Schema::create('career_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('post_id')->constrained('career_posts')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->text('snapshot');
            $t->string('status', 20)->default('Submitted');
            $t->dateTime('submitted_at');
            $t->unique(['post_id','student_id']);
        });
    }

    public function down(): void
    {
        foreach (['career_applications','career_posts','student_cvs','lab_bookings','lab_slots'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
