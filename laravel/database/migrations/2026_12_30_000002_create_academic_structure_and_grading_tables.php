<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_terms')) {
            Schema::create('academic_terms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 40);
                $table->string('term_type', 25)->default('semester');
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('is_current')->default(false);
                $table->string('status', 20)->default('Active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'code'], 'uq_academic_terms_school_code');
            });
        }

        if (! Schema::hasTable('academic_programs')) {
            Schema::create('academic_programs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->string('program_code', 40);
                $table->string('program_name', 160);
                $table->string('level', 30)->default('k12');
                $table->unsignedTinyInteger('duration_terms')->default(2);
                $table->unsignedSmallInteger('total_credits')->nullable();
                $table->string('status', 20)->default('Active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'program_code'], 'uq_academic_programs_school_code');
            });
        }

        if (! Schema::hasTable('grading_scales')) {
            Schema::create('grading_scales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('grade_letter', 25);
                $table->decimal('min_percentage', 5, 2);
                $table->decimal('max_percentage', 5, 2);
                $table->decimal('grade_points', 4, 2)->default(0);
                $table->string('status_label', 30)->default('Pass');
                $table->string('remarks', 120)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['school_id', 'grade_letter'], 'uq_grading_scales_school_letter');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->index();
            }
            if (! Schema::hasColumn('students', 'current_term_id')) {
                $table->unsignedBigInteger('current_term_id')->nullable()->index();
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->index();
            }
            if (! Schema::hasColumn('courses', 'academic_term_id')) {
                $table->unsignedBigInteger('academic_term_id')->nullable()->index();
            }
        });

        Schema::table('examinations', function (Blueprint $table) {
            if (! Schema::hasColumn('examinations', 'academic_term_id')) {
                $table->unsignedBigInteger('academic_term_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('examinations', function (Blueprint $table) {
            if (Schema::hasColumn('examinations', 'academic_term_id')) {
                $table->dropIndex(['academic_term_id']);
                $table->dropColumn('academic_term_id');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            foreach (['academic_term_id', 'program_id'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $table->dropIndex([$col]);
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('students', function (Blueprint $table) {
            foreach (['current_term_id', 'program_id'] as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropIndex([$col]);
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('academic_programs');
        Schema::dropIfExists('academic_terms');
    }
};
