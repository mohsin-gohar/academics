<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', fn (Blueprint $table) => $table->boolean('accepts_text_submissions')->default(false));
        Schema::create('assessment_text_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('answer');
            $table->timestamp('submitted_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id','student_id'], 'uq_assessment_text_submission');
            $table->index(['school_id','student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_text_submissions');
        Schema::table('assessments', fn (Blueprint $table) => $table->dropColumn('accepts_text_submissions'));
    }
};
