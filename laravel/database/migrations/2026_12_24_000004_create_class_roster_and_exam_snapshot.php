<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('class_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            // NULL means historical membership; only one current membership per student.
            $table->unsignedTinyInteger('current_slot')->nullable()->default(1);
            $table->timestamps();
            $table->unique(['student_id', 'current_slot']);
            $table->index(['school_id', 'class_id', 'current_slot']);
        });
        Schema::table('examinations', function (Blueprint $table) {
            $table->timestamp('roster_frozen_at')->nullable();
        });
        Schema::table('results', function (Blueprint $table) {
            $table->string('outcome_status', 16)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('results', fn (Blueprint $table) => $table->dropColumn('outcome_status'));
        Schema::table('examinations', fn (Blueprint $table) => $table->dropColumn('roster_frozen_at'));
        Schema::dropIfExists('class_memberships');
    }
};
